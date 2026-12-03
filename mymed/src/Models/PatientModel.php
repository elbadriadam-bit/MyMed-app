<?php

require_once __DIR__ . '/../../config/database.php';

class PatientModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    public function searchDoctors(string $query = '', string $specialite = '', string $mode = '', bool $onlyAvailableHome = false): array
    {
        $sql = "
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.langues,
                p.specialite,
                p.num_ordre,
                p.est_valide,
                p.dispo_domicile,
                p.adresse_cabinet,
                p.ville,
                p.latitude,
                p.longitude,
                p.tarif_cabinet,
                p.tarif_domicile,
                p.note_moyenne,
                p.bio
            FROM utilisateurs u
            INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
            WHERE u.role = 'medecin'
              AND u.statut_compte = 'actif'
              AND p.est_valide = 1
        ";

        $params = [];

        if ($specialite !== '') {
            $sql .= " AND p.specialite = :specialite";
            $params['specialite'] = $specialite;
        }

        if ($onlyAvailableHome || $mode === 'domicile') {
            $sql .= " AND p.dispo_domicile = 1";
        }

        if ($query !== '') {
            $sql .= " AND (
                u.nom LIKE :q
                OR u.prenom LIKE :q
                OR p.specialite LIKE :q
                OR p.ville LIKE :q
                OR p.bio LIKE :q
            )";
            $params['q'] = '%' . $query . '%';
        }

        $sql .= " ORDER BY p.note_moyenne DESC, u.nom ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getSpecialties(): array
    {
        $stmt = $this->pdo->query("
            SELECT DISTINCT specialite
            FROM profils_medecins
            WHERE est_valide = 1
            ORDER BY specialite ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findDoctorById(int $doctorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                u.id,
                u.nom,
                u.prenom,
                u.telephone,
                u.langues,
                p.specialite,
                p.dispo_domicile,
                p.adresse_cabinet,
                p.ville,
                p.latitude,
                p.longitude,
                p.tarif_cabinet,
                p.tarif_domicile,
                p.note_moyenne
            FROM utilisateurs u
            INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
            WHERE u.id = :id
              AND u.role = 'medecin'
              AND p.est_valide = 1
            LIMIT 1
        ");
        $stmt->execute(['id' => $doctorId]);
        $doc = $stmt->fetch();

        return $doc ?: null;
    }

    /**
     * Crée une consultation et son paiement associé (relation UML <<include>>).
     */
    public function bookConsultationWithPayment(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmtConsult = $this->pdo->prepare("
                INSERT INTO consultations (
                    patient_id, medecin_id, mode, symptomes_motif,
                    adresse_visite, lat_patient, lng_patient,
                    statut, montant, date_consultation
                ) VALUES (
                    :patient_id, :medecin_id, :mode, :symptomes,
                    :adresse_visite, :lat_patient, :lng_patient,
                    'en_attente', :montant, :date_consultation
                )
            ");

            $stmtConsult->execute([
                'patient_id'        => $data['patient_id'],
                'medecin_id'        => $data['medecin_id'],
                'mode'              => $data['mode'],
                'symptomes'         => $data['symptomes_motif'],
                'adresse_visite'    => $data['adresse_visite'] ?: null,
                'lat_patient'       => $data['lat_patient'] ?? null,
                'lng_patient'       => $data['lng_patient'] ?? null,
                'montant'           => $data['montant'],
                'date_consultation' => $data['date_consultation'],
            ]);

            $consultationId = (int) $this->pdo->lastInsertId();
            $reference      = 'TXN-MYMED-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $stmtPay = $this->pdo->prepare("
                INSERT INTO paiements (
                    consultation_id, reference_transaction, methode, montant, statut_paiement
                ) VALUES (
                    :consultation_id, :ref, :methode, :montant, 'paye'
                )
            ");

            $stmtPay->execute([
                'consultation_id' => $consultationId,
                'ref'             => $reference,
                'methode'         => $data['methode_paiement'],
                'montant'         => $data['montant'],
            ]);

            $this->pdo->commit();
            return $consultationId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getPatientConsultations(int $patientId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                c.*,
                u.nom AS medecin_nom,
                u.prenom AS medecin_prenom,
                p.specialite,
                p.adresse_cabinet,
                p.ville,
                pa.reference_transaction,
                pa.statut_paiement,
                o.contenu_prescription,
                o.notes_cliniques,
                o.date_emission AS ordonnance_date
            FROM consultations c
            INNER JOIN utilisateurs u ON u.id = c.medecin_id
            INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
            LEFT JOIN paiements pa ON pa.consultation_id = c.id
            LEFT JOIN ordonnances o ON o.consultation_id = c.id
            WHERE c.patient_id = :patient_id
            ORDER BY c.date_consultation DESC, c.id DESC
        ");
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }
}