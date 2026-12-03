<?php

require_once __DIR__ . '/../../config/database.php';

class UserModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, nom, prenom, email, mot_de_passe_hash, telephone, role, langues, statut_compte
            FROM utilisateurs
            WHERE email = :email
            LIMIT 1
        ");
        $stmt->execute(['email' => trim(mb_strtolower($email))]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function registerUser(array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe_hash, telephone, role, statut_compte)
                VALUES (:nom, :prenom, :email, :hash, :telephone, :role, :statut)
            ");

            $role   = $data['role'] === 'medecin' ? 'medecin' : 'patient';
            $statut = $role === 'medecin' ? 'en_attente' : 'actif';

            $stmt->execute([
                'nom'       => trim($data['nom']),
                'prenom'    => trim($data['prenom']),
                'email'     => trim(mb_strtolower($data['email'])),
                'hash'      => password_hash($data['password'], PASSWORD_DEFAULT),
                'telephone' => trim($data['telephone'] ?? ''),
                'role'      => $role,
                'statut'    => $statut,
            ]);

            $userId = (int) $this->pdo->lastInsertId();

            if ($role === 'medecin') {
                $stmtMed = $this->pdo->prepare("
                    INSERT INTO profils_medecins (utilisateur_id, specialite, num_ordre, est_valide, dispo_domicile, adresse_cabinet, ville)
                    VALUES (:uid, :specialite, :num_ordre, 0, 1, :adresse, :ville)
                ");
                $stmtMed->execute([
                    'uid'        => $userId,
                    'specialite' => trim($data['specialite'] ?? 'Médecin Généraliste'),
                    'num_ordre'  => trim($data['num_ordre'] ?? ('OM-' . random_int(10000, 99999))),
                    'adresse'    => trim($data['adresse_cabinet'] ?? 'Tanger Centre'),
                    'ville'      => trim($data['ville'] ?? 'Tanger'),
                ]);
            }

            $this->pdo->commit();
            return $userId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}