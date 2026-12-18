<?php

class Medecin
{
    public static function lister_specialites(): array
    {
        return Database::get()->query('SELECT id, nom FROM specialites ORDER BY nom')->fetchAll();
    }

    // Le patient tape "fièvre, mal de gorge" ou une phrase entière :
    // on renvoie les spécialités liées aux symptômes reconnus.
    public static function specialites_pour_symptomes(string $texte): array
    {
        $texte = trim($texte);
        if ($texte === '') {
            return [];
        }

        // cas 1 : un symptôme connu apparaît dans la phrase
        $conditions = ["? LIKE CONCAT('%', sy.nom, '%')"];
        $params = [$texte];

        // cas 2 : le patient a tapé le début d'un symptôme (séparés par des virgules)
        foreach (explode(',', $texte) as $mot) {
            if (trim($mot) !== '') {
                $conditions[] = 'sy.nom LIKE ?';
                $params[] = like_securise($mot);
            }
        }

        $sql = 'SELECT DISTINCT sp.id, sp.nom
                FROM symptomes sy
                JOIN symptome_specialite ss ON ss.symptome_id = sy.id
                JOIN specialites sp ON sp.id = ss.specialite_id
                WHERE ' . implode(' OR ', $conditions) . '
                ORDER BY sp.nom';
        $st = Database::get()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    // Message 2-4 du diagramme de séquence : rechercherMédecins(critères)
    // Critères possibles : specialite_ids, mode, langue, tarif_max, dispo_aujourdhui, lat, lng, tri
    public static function rechercher(array $c): array
    {
        $params_select = [];
        $where = ["m.statut_validation = 'valide'", 'u.actif = 1'];
        $params_where = [];

        $avec_distance = isset($c['lat'], $c['lng']) && is_numeric($c['lat']) && is_numeric($c['lng']);
        if ($avec_distance) {
            // formule de haversine, résultat en km
            $distance = ', (6371 * ACOS(LEAST(1,
                            COS(RADIANS(?)) * COS(RADIANS(cab.latitude)) * COS(RADIANS(cab.longitude) - RADIANS(?))
                            + SIN(RADIANS(?)) * SIN(RADIANS(cab.latitude))))) AS distance_km';
            $params_select = [$c['lat'], $c['lng'], $c['lat']];
        } else {
            $distance = ', NULL AS distance_km';
        }

        if (!empty($c['specialite_ids'])) {
            $ids = array_map('intval', $c['specialite_ids']);
            $where[] = 'm.specialite_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params_where = array_merge($params_where, $ids);
        }

        $mode = $c['mode'] ?? '';
        if ($mode === 'domicile') {
            // seulement les médecins qui ont activé "disponible pour visite à domicile"
            $where[] = 'm.visite_domicile = 1 AND m.dispo_domicile = 1';
        } elseif ($mode === 'cabinet') {
            $where[] = 'cab.id IS NOT NULL';
        }

        if (!empty($c['langue'])) {
            $where[] = 'm.langues LIKE ?';
            $params_where[] = like_securise($c['langue']);
        }
        if (!empty($c['tarif_max']) && is_numeric($c['tarif_max'])) {
            $where[] = 'm.tarif <= ?';
            $params_where[] = $c['tarif_max'];
        }
        if (!empty($c['dispo_aujourdhui'])) {
            $sous = "EXISTS (SELECT 1 FROM creneaux cr
                             WHERE cr.medecin_id = m.utilisateur_id AND cr.statut = 'libre'
                               AND cr.date_creneau = ? AND cr.heure_debut > ?";
            $params_where[] = date('Y-m-d');
            $params_where[] = date('H:i:s');
            if ($mode === 'cabinet' || $mode === 'domicile') {
                $sous .= ' AND cr.mode = ?';
                $params_where[] = $mode;
            }
            $where[] = $sous . ')';
        }

        $tri = $c['tri'] ?? '';
        $ordre = match (true) {
            $tri === 'tarif'                       => 'm.tarif ASC',
            $tri === 'distance' && $avec_distance  => 'distance_km IS NULL, distance_km ASC',
            $tri === 'note'                        => 'note DESC, nb_avis DESC',
            default                                => 'note DESC, u.nom ASC',
        };

        $sql = "SELECT m.utilisateur_id AS id, u.nom, u.prenom, s.nom AS specialite, m.tarif, m.langues,
                       m.visite_domicile, m.dispo_domicile,
                       cab.adresse AS cabinet_adresse, cab.ville AS cabinet_ville,
                       COALESCE(a.moyenne, 0) AS note, COALESCE(a.nb, 0) AS nb_avis
                       $distance
                FROM medecins m
                JOIN utilisateurs u ON u.id = m.utilisateur_id
                JOIN specialites s ON s.id = m.specialite_id
                LEFT JOIN cabinets cab ON cab.medecin_id = m.utilisateur_id
                LEFT JOIN (SELECT medecin_id, AVG(note) AS moyenne, COUNT(*) AS nb
                           FROM avis WHERE visible = 1 GROUP BY medecin_id) a ON a.medecin_id = m.utilisateur_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY $ordre
                LIMIT 50";

        $st = Database::get()->prepare($sql);
        $st->execute(array_merge($params_select, $params_where));
        $lignes = $st->fetchAll();

        foreach ($lignes as &$l) {
            $l['note'] = round((float) $l['note'], 1);
            if ($l['distance_km'] !== null) {
                $l['distance_km'] = round((float) $l['distance_km'], 1);
            }
        }
        return $lignes;
    }

    // fiche d'un médecin. Par défaut seulement s'il est validé (ce que voit un patient).
    public static function trouver(int $id, bool $seulement_valide = true): ?array
    {
        $sql = 'SELECT m.utilisateur_id AS id, m.specialite_id, m.numero_ordre, m.tarif, m.langues, m.bio,
                       m.visite_domicile, m.dispo_domicile, m.statut_validation, m.motif_rejet,
                       u.nom, u.prenom, u.email, u.telephone,
                       s.nom AS specialite,
                       cab.adresse AS cabinet_adresse, cab.ville AS cabinet_ville,
                       cab.latitude, cab.longitude,
                       COALESCE(a.moyenne, 0) AS note, COALESCE(a.nb, 0) AS nb_avis
                FROM medecins m
                JOIN utilisateurs u ON u.id = m.utilisateur_id
                JOIN specialites s ON s.id = m.specialite_id
                LEFT JOIN cabinets cab ON cab.medecin_id = m.utilisateur_id
                LEFT JOIN (SELECT medecin_id, AVG(note) AS moyenne, COUNT(*) AS nb
                           FROM avis WHERE visible = 1 GROUP BY medecin_id) a ON a.medecin_id = m.utilisateur_id
                WHERE m.utilisateur_id = ?';
        if ($seulement_valide) {
            $sql .= " AND m.statut_validation = 'valide' AND u.actif = 1";
        }
        $st = Database::get()->prepare($sql);
        $st->execute([$id]);
        $m = $st->fetch();
        if (!$m) {
            return null;
        }
        $m['note'] = round((float) $m['note'], 1);
        return $m;
    }

    // bouton "Disponible pour visite à domicile" du tableau de bord médecin
    public static function definir_dispo_domicile(int $id, bool $actif): bool
    {
        $st = Database::get()->prepare('UPDATE medecins SET dispo_domicile = ? WHERE utilisateur_id = ? AND visite_domicile = 1');
        $st->execute([$actif ? 1 : 0, $id]);
        return $st->rowCount() > 0;
    }

    // ---------- côté admin ----------

    public static function lister_par_validation(string $statut): array
    {
        $st = Database::get()->prepare(
            'SELECT m.utilisateur_id AS id, m.numero_ordre, m.diplome_fichier, m.tarif, m.statut_validation, m.motif_rejet,
                    u.nom, u.prenom, u.email, u.telephone, u.date_creation,
                    s.nom AS specialite, cab.adresse AS cabinet_adresse, cab.ville AS cabinet_ville
             FROM medecins m
             JOIN utilisateurs u ON u.id = m.utilisateur_id
             JOIN specialites s ON s.id = m.specialite_id
             LEFT JOIN cabinets cab ON cab.medecin_id = m.utilisateur_id
             WHERE m.statut_validation = ?
             ORDER BY u.date_creation'
        );
        $st->execute([$statut]);
        return $st->fetchAll();
    }

    public static function changer_validation(int $id, string $decision, string $motif = ''): bool
    {
        if (!in_array($decision, ['valide', 'rejete'], true)) {
            return false;
        }
        $pdo = Database::get();
        $st = $pdo->prepare('UPDATE medecins SET statut_validation = ?, motif_rejet = ? WHERE utilisateur_id = ?');
        $st->execute([$decision, $decision === 'rejete' ? $motif : null, $id]);
        if ($st->rowCount() === 0) {
            return false;
        }
        if ($decision === 'valide') {
            Notification::creer($id, 'validation', 'Votre profil a été validé. Vous apparaissez maintenant dans les recherches.');
        } else {
            Notification::creer($id, 'validation', 'Votre profil a été rejeté. Motif : ' . ($motif ?: 'non précisé'));
        }
        return true;
    }

    // nom du fichier de diplôme (pour le téléchargement par l'admin)
    public static function fichier_diplome(int $id): ?string
    {
        $st = Database::get()->prepare('SELECT diplome_fichier FROM medecins WHERE utilisateur_id = ?');
        $st->execute([$id]);
        return $st->fetchColumn() ?: null;
    }
}
