<?php

require_once __DIR__ . '/../../config/database.php';

class AdminModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    public function getKpis(): array
    {
        $totalUsers = (int)$this->pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
        $totalDoctors = (int)$this->pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'medecin'")->fetchColumn();
        $pendingDoctors = (int)$this->pdo->query("SELECT COUNT(*) FROM profils_medecins WHERE est_valide = 0")->fetchColumn();
        $totalConsultations = (int)$this->pdo->query("SELECT COUNT(*) FROM consultations")->fetchColumn();
        $totalRevenue = (float)$this->pdo->query("SELECT COALESCE(SUM(montant), 0) FROM paiements WHERE statut_paiement = 'paye'")->fetchColumn();
        $openDisputes = (int)$this->pdo->query("SELECT COUNT(*) FROM avis_litiges WHERE est_litige = 1 AND statut_moderation != 'resolu'")->fetchColumn();

        return [
            'total_users'         => $totalUsers,
            'total_doctors'       => $totalDoctors,
            'pending_doctors'     => $pendingDoctors,
            'total_consultations' => $totalConsultations,
            'total_revenue'       => $totalRevenue,
            'open_disputes'       => $openDisputes,
        ];
    }

    public function getAllDoctors(): array
    {
        $stmt =$this->pdo->query("
            SELECT
                u.id, u.nom, u.prenom, u.email, u.telephone, u.statut_compte,
                p.specialite, p.num_ordre, p.est_valide, p.dispo_domicile,
                p.ville, p.tarif_cabinet, p.tarif_domicile
            FROM utilisateurs u
            INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
            WHERE u.role = 'medecin'
            ORDER BY p.est_valide ASC, u.nom ASC
        ");
        return $stmt->fetchAll();
    }

    public function setDoctorValidation(int $doctorId, bool$valid): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt1 =$this->pdo->prepare("
                UPDATE profils_medecins
                SET est_valide = :valide
                WHERE utilisateur_id = :id
            ");
            $stmt1->execute([
                'valide' => $valid ? 1 : 0,
                'id'     => $doctorId,
            ]);

            $stmt2 =$this->pdo->prepare("
                UPDATE utilisateurs
                SET statut_compte = :statut
                WHERE id = :id AND role = 'medecin'
            ");
            $stmt2->execute([
                'statut' => $valid ? 'actif' : 'en_attente',
                'id'     => $doctorId,
            ]);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {$this->pdo->rollBack();
            throw $e;
        }
    }

    public function getAllUsers(): array
    {
        $stmt =$this->pdo->query("
            SELECT id, nom, prenom, email, role, statut_compte, date_creation
            FROM utilisateurs
            ORDER BY id DESC
        ");
        return $stmt->fetchAll();
    }

    public function setUserStatus(int $userId, string$status): bool
    {
        if (!in_array($status, ['actif', 'en_attente', 'suspendu'], true)) {
            return false;
        }

        $stmt =$this->pdo->prepare("
            UPDATE utilisateurs
            SET statut_compte = :statut
            WHERE id = :id
        ");
        $stmt->execute([
            'statut' => $status,
            'id'     => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function getReviewsAndDisputes(): array
    {
        $stmt =$this->pdo->query("
            SELECT
                a.*,
                u.prenom AS auteur_prenom,
                u.nom AS auteur_nom,
                u.email AS auteur_email,
                c.mode,
                c.date_consultation
            FROM avis_litiges a
            INNER JOIN utilisateurs u ON u.id = a.auteur_id
            INNER JOIN consultations c ON c.id = a.consultation_id
            ORDER BY a.est_litige DESC, a.date_creation DESC
        ");
        return $stmt->fetchAll();
    }

    public function moderateReview(int $reviewId, string$moderationStatus): bool
    {
        if (!in_array($moderationStatus, ['publie', 'en_cours', 'resolu', 'masque'], true)) {
            return false;
        }

        $stmt =$this->pdo->prepare("
            UPDATE avis_litiges
            SET statut_moderation = :statut
            WHERE id = :id
        ");
        $stmt->execute([
            'statut' => $moderationStatus,
            'id'     => $reviewId,
        ]);

        return $stmt->rowCount() > 0;
    }
}