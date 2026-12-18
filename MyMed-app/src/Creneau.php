<?php

class Creneau
{
    // Messages 15-18 du diagramme de séquence : chercherCréneaux(idMédecin, mode, lieu, période)
    // La période = une date de départ + un nombre de jours + une plage d'heures.
    public static function chercher(int $id_medecin, string $mode, string $date, int $jours = 3, string $h_min = '00:00', string $h_max = '23:59'): array
    {
        $jours = max(1, min(14, $jours));
        $debut = date('Y-m-d', strtotime($date) ?: time());
        $fin = date('Y-m-d', strtotime("$debut +" . ($jours - 1) . ' days'));

        if (!preg_match('/^\d{2}:\d{2}$/', $h_min)) $h_min = '00:00';
        if (!preg_match('/^\d{2}:\d{2}$/', $h_max)) $h_max = '23:59';

        $st = Database::get()->prepare(
            "SELECT id, mode, date_creneau, heure_debut, heure_fin
             FROM creneaux
             WHERE medecin_id = ? AND mode = ? AND statut = 'libre'
               AND date_creneau BETWEEN ? AND ?
               AND heure_debut >= ? AND heure_fin <= ?
               AND TIMESTAMP(date_creneau, heure_debut) > ?
             ORDER BY date_creneau, heure_debut"
        );
        $st->execute([$id_medecin, $mode, $debut, $fin, $h_min, $h_max, date('Y-m-d H:i:s')]);
        return $st->fetchAll();
    }

    // Le médecin donne une plage (ex : 9h-12h) et une durée, on découpe en créneaux.
    public static function ajouter_plage(int $id_medecin, string $mode, string $date, string $debut, string $fin, int $duree): array
    {
        if (!in_array($mode, ['cabinet', 'domicile'], true)) {
            return ['ok' => false, 'erreur' => 'Mode invalide.'];
        }
        if ($duree < 15 || $duree > 240) {
            return ['ok' => false, 'erreur' => 'La durée doit être entre 15 et 240 minutes.'];
        }
        $t_debut = strtotime("$date $debut");
        $t_fin = strtotime("$date $fin");
        if (!$t_debut || !$t_fin || $t_fin <= $t_debut) {
            return ['ok' => false, 'erreur' => "L'heure de fin doit être après l'heure de début."];
        }
        if ($t_debut <= time()) {
            return ['ok' => false, 'erreur' => 'Impossible de créer des créneaux dans le passé.'];
        }

        $pdo = Database::get();

        if ($mode === 'domicile') {
            $st = $pdo->prepare('SELECT visite_domicile FROM medecins WHERE utilisateur_id = ?');
            $st->execute([$id_medecin]);
            if (!$st->fetchColumn()) {
                return ['ok' => false, 'erreur' => 'Tu ne proposes pas de visites à domicile (voir ton profil).'];
            }
        }

        $existe = $pdo->prepare(
            'SELECT COUNT(*) FROM creneaux WHERE medecin_id = ? AND date_creneau = ? AND heure_debut < ? AND heure_fin > ?'
        );
        $ajoute = $pdo->prepare(
            'INSERT INTO creneaux (medecin_id, mode, date_creneau, heure_debut, heure_fin) VALUES (?, ?, ?, ?, ?)'
        );

        $crees = 0;
        $ignores = 0;
        for ($t = $t_debut; $t + $duree * 60 <= $t_fin && $crees + $ignores < 40; $t += $duree * 60) {
            $h1 = date('H:i:s', $t);
            $h2 = date('H:i:s', $t + $duree * 60);
            $existe->execute([$id_medecin, $date, $h2, $h1]);
            if ($existe->fetchColumn() > 0) {
                $ignores++;   // chevauche un créneau déjà présent
                continue;
            }
            $ajoute->execute([$id_medecin, $mode, $date, $h1, $h2]);
            $crees++;
        }
        return ['ok' => true, 'crees' => $crees, 'ignores' => $ignores];
    }

    // on ne peut supprimer qu'un créneau libre et jamais utilisé
    public static function supprimer(int $id_medecin, int $id_creneau): bool
    {
        $st = Database::get()->prepare(
            "DELETE FROM creneaux
             WHERE id = ? AND medecin_id = ? AND statut = 'libre'
               AND NOT EXISTS (SELECT 1 FROM rendez_vous r WHERE r.creneau_id = creneaux.id)"
        );
        $st->execute([$id_creneau, $id_medecin]);
        return $st->rowCount() > 0;
    }

    // planning du médecin à partir d'aujourd'hui
    public static function planning(int $id_medecin): array
    {
        $st = Database::get()->prepare(
            "SELECT c.*, r.id AS rdv_id, r.statut AS rdv_statut, u.nom AS patient_nom, u.prenom AS patient_prenom
             FROM creneaux c
             LEFT JOIN rendez_vous r ON r.creneau_id = c.id AND r.statut IN ('en_attente','confirme','termine','paye')
             LEFT JOIN utilisateurs u ON u.id = r.patient_id
             WHERE c.medecin_id = ? AND c.date_creneau >= ?
             ORDER BY c.date_creneau, c.heure_debut"
        );
        $st->execute([$id_medecin, date('Y-m-d')]);
        return $st->fetchAll();
    }
}
