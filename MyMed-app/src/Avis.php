<?php

class Avis
{
    // un patient ne peut noter qu'un rendez-vous terminé, et une seule fois
    public static function ajouter(int $id_rdv, int $id_patient, int $note, string $commentaire): ?string
    {
        if ($note < 1 || $note > 5) {
            return 'La note doit être entre 1 et 5.';
        }
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT medecin_id, statut FROM rendez_vous WHERE id = ? AND patient_id = ?');
        $st->execute([$id_rdv, $id_patient]);
        $rdv = $st->fetch();
        if (!$rdv || !in_array($rdv['statut'], ['termine', 'paye'], true)) {
            return 'Tu peux donner ton avis seulement après la consultation.';
        }
        try {
            $st = $pdo->prepare(
                'INSERT INTO avis (rdv_id, patient_id, medecin_id, note, commentaire, date_avis) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$id_rdv, $id_patient, $rdv['medecin_id'], $note, mb_substr(trim($commentaire), 0, 500) ?: null, date('Y-m-d H:i:s')]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                return 'Tu as déjà donné ton avis pour ce rendez-vous.';
            }
            throw $ex;
        }
        return null;
    }

    // on n'affiche que le prénom + l'initiale du nom
    public static function pour_medecin(int $id_medecin, int $limite = 10): array
    {
        $st = Database::get()->prepare(
            "SELECT a.note, a.commentaire, a.date_avis, CONCAT(u.prenom, ' ', LEFT(u.nom, 1), '.') AS auteur
             FROM avis a JOIN utilisateurs u ON u.id = a.patient_id
             WHERE a.medecin_id = ? AND a.visible = 1
             ORDER BY a.date_avis DESC LIMIT " . (int) $limite
        );
        $st->execute([$id_medecin]);
        return $st->fetchAll();
    }

    // ---------- modération (admin) ----------

    public static function tous(): array
    {
        return Database::get()->query(
            "SELECT a.*, CONCAT(p.prenom, ' ', p.nom) AS patient, CONCAT('Dr ', m.nom) AS medecin
             FROM avis a
             JOIN utilisateurs p ON p.id = a.patient_id
             JOIN utilisateurs m ON m.id = a.medecin_id
             ORDER BY a.date_avis DESC"
        )->fetchAll();
    }

    public static function basculer_visibilite(int $id): void
    {
        Database::get()->prepare('UPDATE avis SET visible = 1 - visible WHERE id = ?')->execute([$id]);
    }
}
