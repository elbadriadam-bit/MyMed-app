<?php

// Chiffres du tableau de bord admin (indicateurs du cahier de cadrage :
// nombre de consultations, zones les plus demandées, volume financier)

class Statistiques
{
    public static function tableau_de_bord(): array
    {
        $pdo = Database::get();
        $s = [];

        $s['rdv_par_statut'] = $pdo->query('SELECT statut, COUNT(*) FROM rendez_vous GROUP BY statut')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        $s['nb_patients'] = (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'patient' AND actif = 1")->fetchColumn();
        $s['nb_medecins'] = (int) $pdo->query("SELECT COUNT(*) FROM medecins WHERE statut_validation = 'valide'")->fetchColumn();
        $s['medecins_en_attente'] = (int) $pdo->query("SELECT COUNT(*) FROM medecins WHERE statut_validation = 'en_attente'")->fetchColumn();

        // consultations effectuées = terminées ou payées
        $s['consultations'] = (int) $pdo->query("SELECT COUNT(*) FROM rendez_vous WHERE statut IN ('termine','paye')")->fetchColumn();
        $s['par_mode'] = $pdo->query("SELECT mode, COUNT(*) FROM rendez_vous WHERE statut IN ('termine','paye') GROUP BY mode")
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        $s['volume'] = (float) $pdo->query("SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE statut = 'reussi'")->fetchColumn();

        // zones les plus demandées : ville du cabinet du médecin, toutes demandes confondues
        $s['zones'] = $pdo->query(
            'SELECT cab.ville, COUNT(*) AS nb
             FROM rendez_vous r JOIN cabinets cab ON cab.medecin_id = r.medecin_id
             GROUP BY cab.ville ORDER BY nb DESC LIMIT 5'
        )->fetchAll();

        $s['specialites'] = $pdo->query(
            'SELECT sp.nom, COUNT(*) AS nb
             FROM rendez_vous r
             JOIN medecins m ON m.utilisateur_id = r.medecin_id
             JOIN specialites sp ON sp.id = m.specialite_id
             GROUP BY sp.nom ORDER BY nb DESC LIMIT 5'
        )->fetchAll();

        $s['par_mois'] = $pdo->query(
            "SELECT DATE_FORMAT(c.date_creneau, '%Y-%m') AS mois, COUNT(*) AS nb
             FROM rendez_vous r JOIN creneaux c ON c.id = r.creneau_id
             WHERE r.statut IN ('termine','paye')
             GROUP BY mois ORDER BY mois DESC LIMIT 6"
        )->fetchAll();

        return $s;
    }

    public static function lister_utilisateurs(): array
    {
        return Database::get()->query(
            'SELECT id, role, nom, prenom, email, telephone, actif, date_creation
             FROM utilisateurs ORDER BY role, nom'
        )->fetchAll();
    }

    public static function changer_activation(int $id, bool $actif): void
    {
        // on évite que l'admin se désactive lui-même
        $st = Database::get()->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ? AND role <> 'admin'");
        $st->execute([$actif ? 1 : 0, $id]);
    }
}
