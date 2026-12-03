<?php

require_once __DIR__ . '/../../config/database.php';

class MedecinModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    public function getProfile(int $medecinId): ?array
    {
        $stmt =$this->pdo->prepare("
            SELECT
                u.id, u.nom, u.prenom, u.email, u.telephone, u.langues, u.statut_compte,
                p.specialite, p.num_ordre, p.est_valide, p.dispo_domicile,
                p.adresse_cabinet, p.ville, p.latitude, p.longitude,
                p.tarif_cabinet, p.tarif_domicile, p.note_moyenne, p.bio
            FROM utilisateurs u
            INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' =>$medecinId]);
        $row =$stmt->fetch();

        return $row ?: null;
    }

    public function toggleHomeAvailability(int $medecinId, int$dispoDomicile): void
    {
        $stmt =$this->pdo->prepare("
            UPDATE profils_medecins
            SET dispo_domicile = :dispo
            WHERE utilisateur_id = :id
        ");
        $stmt->execute([
            'dispo' => $dispoDomicile ? 1 : 0,
            'id'    => $medecinId,
        ]);
    }

    public function getConsultationsForDoctor(int $medecinId): array
    {
        $stmt =$this->pdo->prepare("
            SELECT
                c.*,
                u.nom AS patient_nom,
                u.prenom AS patient_prenom,
                u.email AS patient_email,
                u.telephone AS patient_telephone,
                pa.statut_paiement,
                pa.reference_transaction,
                o.id AS ordonnance_id,
                o.contenu_prescription,
                o.notes_cliniques
            FROM consultations c
            INNER JOIN utilisateurs u ON u.id = c.patient_id
            LEFT JOIN paiements pa ON pa.consultation_id = c.id
            LEFT JOIN ordonnances o ON o.consultation_id = c.id
            WHERE c.medecin_id = :medecin_id
            ORDER BY FIELD(c.statut, 'en_attente', 'acceptee', 'en_route', 'terminee', 'refusee', 'annulee'),
                     c.date_consultation DESC
        ");
        $stmt->execute(['medecin_id' =>$medecinId]);

        return $stmt->fetchAll();
    }

    public function updateConsultationStatus(int $consultationId, int $medecinId, string$statut): bool
    {
        $allowed = ['acceptee', 'refusee', 'en_route', 'terminee'];
        if (!in_array($statut,$allowed, true)) {
            return false;
        }

        $stmt =$this->pdo->prepare("
            UPDATE consultations
            SET statut = :statut
            WHERE id = :id AND medecin_id = :medecin_id
        ");
        $stmt->execute([
            'statut'     => $statut,
            'id'         => $consultationId,
            'medecin_id' => $medecinId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function savePrescription(int $consultationId, int $medecinId, string$contenu, string $notes): bool
    {
        $check =$this->pdo->prepare("
            SELECT id FROM consultations WHERE id = :id AND medecin_id = :medecin_id LIMIT 1
        ");
        $check->execute([
            'id'         => $consultationId,
            'medecin_id' => $medecinId,
        ]);
        if (!$check->fetch()) {
            return false;
        }

        $stmt =$this->pdo->prepare("
            INSERT INTO ordonnances (consultation_id, medecin_id, contenu_prescription, notes_cliniques)
            VALUES (:cid, :mid, :contenu, :notes)
            ON DUPLICATE KEY UPDATE
                contenu_prescription = VALUES(contenu_prescription),
                notes_cliniques = VALUES(notes_cliniques),
                date_emission = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            'cid'     => $consultationId,
            'mid'     => $medecinId,
            'contenu' => $contenu,
            'notes'   => $notes ?: null,
        ]);

        return true;
    }
}