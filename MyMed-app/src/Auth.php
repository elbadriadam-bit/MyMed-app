<?php

class Auth
{
    private static ?array $courant = null;

    // utilisateur connecté (ou null). On relit la base à chaque requête
    // pour que la désactivation d'un compte par l'admin soit immédiate.
    public static function utilisateur(): ?array
    {
        if (self::$courant !== null) {
            return self::$courant;
        }
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return null;
        }
        $st = Database::get()->prepare('SELECT id, role, nom, prenom, email, actif FROM utilisateurs WHERE id = ?');
        $st->execute([$id]);
        $u = $st->fetch();
        if (!$u || !$u['actif']) {
            unset($_SESSION['user_id']);
            return null;
        }
        return self::$courant = $u;
    }

    // à mettre en haut des pages protégées : Auth::exiger('patient')
    public static function exiger(string ...$roles): array
    {
        $u = self::utilisateur();
        if (!$u) {
            flash('erreur', 'Connecte-toi pour accéder à cette page.');
            rediriger('connexion.php');
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            http_response_code(403);
            exit('Accès interdit pour ce type de compte.');
        }
        return $u;
    }

    public static function accueil_du_role(string $role): string
    {
        return match ($role) {
            'patient' => 'patient/index.php',
            'medecin' => 'medecin/index.php',
            default   => 'admin/index.php',
        };
    }

    // renvoie un message d'erreur, ou null si la connexion a réussi
    public static function connecter(string $email, string $mdp): ?string
    {
        if (($_SESSION['echecs'] ?? 0) >= 5 && time() - ($_SESSION['dernier_echec'] ?? 0) < 300) {
            return 'Trop de tentatives. Réessaie dans quelques minutes.';
        }

        $st = Database::get()->prepare('SELECT * FROM utilisateurs WHERE email = ?');
        $st->execute([trim($email)]);
        $u = $st->fetch();

        if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
            $_SESSION['echecs'] = ($_SESSION['echecs'] ?? 0) + 1;
            $_SESSION['dernier_echec'] = time();
            return 'Email ou mot de passe incorrect.';
        }
        if (!$u['actif']) {
            return "Ce compte est désactivé. Contacte l'administration.";
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $u['id'];
        unset($_SESSION['echecs'], $_SESSION['dernier_echec']);
        self::$courant = null;
        return null;
    }

    public static function deconnecter(): void
    {
        // on vide la session et on change d'identifiant (l'ancien fichier de session est supprimé)
        $_SESSION = [];
        session_regenerate_id(true);
        self::$courant = null;
    }

    // ------------------------------------------------------------
    // Inscription
    // ------------------------------------------------------------

    // contrôles communs patient / médecin
    private static function verifier_compte(array $d, string $role): array
    {
        $erreurs = [];
        $pdo = Database::get();

        if (trim($d['nom'] ?? '') === '')    $erreurs[] = 'Le nom est obligatoire.';
        if (trim($d['prenom'] ?? '') === '') $erreurs[] = 'Le prénom est obligatoire.';

        $email = trim($d['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse email n'est pas valide.";
        } else {
            $domaine = config('domaine_patient', '');
            if ($role === 'patient' && $domaine !== '' && !str_ends_with(strtolower($email), '@' . strtolower($domaine))) {
                $erreurs[] = "Inscription réservée aux adresses @$domaine.";
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ?');
            $st->execute([$email]);
            if ($st->fetchColumn() > 0) {
                $erreurs[] = 'Cet email est déjà utilisé.';
            }
        }

        $tel = preg_replace('/[\s.-]/', '', $d['telephone'] ?? '');
        if ($tel !== '' && !preg_match('/^(\+212|0)[5-7][0-9]{8}$/', $tel)) {
            $erreurs[] = 'Numéro de téléphone invalide (ex : 0612345678).';
        }

        $mdp = $d['mot_de_passe'] ?? '';
        if (strlen($mdp) < 8) {
            $erreurs[] = 'Le mot de passe doit faire au moins 8 caractères.';
        }
        if ($mdp !== ($d['mot_de_passe2'] ?? '')) {
            $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }
        return $erreurs;
    }

    private static function inserer_utilisateur(PDO $pdo, array $d, string $role): int
    {
        $tel = preg_replace('/[\s.-]/', '', $d['telephone'] ?? '');
        $st = $pdo->prepare(
            'INSERT INTO utilisateurs (role, nom, prenom, email, mot_de_passe, telephone, date_creation)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $role,
            trim($d['nom']),
            trim($d['prenom']),
            trim($d['email']),
            password_hash($d['mot_de_passe'], PASSWORD_DEFAULT),
            $tel !== '' ? $tel : null,
            date('Y-m-d H:i:s'),
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function inscrire_patient(array $d): array
    {
        $erreurs = self::verifier_compte($d, 'patient');

        $naissance = trim($d['date_naissance'] ?? '');
        if ($naissance !== '') {
            $t = strtotime($naissance);
            if (!$t || $t > time()) {
                $erreurs[] = 'Date de naissance invalide.';
            }
        }
        if ($erreurs) {
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        $pdo = Database::get();
        try {
            $pdo->beginTransaction();
            $id = self::inserer_utilisateur($pdo, $d, 'patient');
            $st = $pdo->prepare('INSERT INTO patients (utilisateur_id, date_naissance, adresse, ville, filiere) VALUES (?, ?, ?, ?, ?)');
            $st->execute([
                $id,
                $naissance !== '' ? $naissance : null,
                trim($d['adresse'] ?? '') ?: null,
                trim($d['ville'] ?? '') ?: 'Tanger',
                trim($d['filiere'] ?? '') ?: null,
            ]);
            $pdo->commit();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            // 23000 = doublon (deux inscriptions avec le même email en même temps)
            if ($ex->getCode() === '23000') {
                return ['ok' => false, 'erreurs' => ['Cet email est déjà utilisé.']];
            }
            throw $ex;
        }
        return ['ok' => true, 'id' => $id];
    }

    public static function inscrire_medecin(array $d, array $fichier): array
    {
        $erreurs = self::verifier_compte($d, 'medecin');
        $pdo = Database::get();

        $st = $pdo->prepare('SELECT COUNT(*) FROM specialites WHERE id = ?');
        $st->execute([(int) ($d['specialite_id'] ?? 0)]);
        if (!$st->fetchColumn()) {
            $erreurs[] = 'Choisis une spécialité.';
        }

        $ordre = trim($d['numero_ordre'] ?? '');
        if ($ordre === '') {
            $erreurs[] = "Le numéro d'inscription à l'Ordre des Médecins est obligatoire.";
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM medecins WHERE numero_ordre = ?');
            $st->execute([$ordre]);
            if ($st->fetchColumn() > 0) {
                $erreurs[] = "Ce numéro d'ordre est déjà enregistré.";
            }
        }

        $tarif = str_replace(',', '.', trim($d['tarif'] ?? ''));
        if (!is_numeric($tarif) || $tarif <= 0 || $tarif > 5000) {
            $erreurs[] = 'Tarif invalide.';
        }

        if (trim($d['cabinet_adresse'] ?? '') === '') {
            $erreurs[] = "L'adresse du cabinet est obligatoire.";
        }

        $lat = trim($d['latitude'] ?? '');
        $lng = trim($d['longitude'] ?? '');
        if ($lat !== '' || $lng !== '') {
            if (!is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) {
                $erreurs[] = 'Coordonnées GPS invalides.';
            }
        }

        [$nom_fichier, $err_fichier] = self::enregistrer_diplome($fichier);
        if ($err_fichier) {
            $erreurs[] = $err_fichier;
        }

        if ($erreurs) {
            if ($nom_fichier) {
                @unlink(self::dossier_diplomes() . '/' . $nom_fichier);
            }
            return ['ok' => false, 'erreurs' => $erreurs];
        }

        try {
            $pdo->beginTransaction();
            $id = self::inserer_utilisateur($pdo, $d, 'medecin');

            $st = $pdo->prepare(
                'INSERT INTO medecins (utilisateur_id, specialite_id, numero_ordre, diplome_fichier, tarif, langues, visite_domicile)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $id,
                (int) $d['specialite_id'],
                $ordre,
                $nom_fichier,
                $tarif,
                trim($d['langues'] ?? '') ?: 'Français, Arabe',
                empty($d['visite_domicile']) ? 0 : 1,
            ]);

            $st = $pdo->prepare('INSERT INTO cabinets (medecin_id, adresse, ville, latitude, longitude) VALUES (?, ?, ?, ?, ?)');
            $st->execute([
                $id,
                trim($d['cabinet_adresse']),
                trim($d['cabinet_ville'] ?? '') ?: 'Tanger',
                $lat !== '' ? $lat : null,
                $lng !== '' ? $lng : null,
            ]);
            $pdo->commit();
        } catch (PDOException $ex) {
            $pdo->rollBack();
            @unlink(self::dossier_diplomes() . '/' . $nom_fichier);
            if ($ex->getCode() === '23000') {
                return ['ok' => false, 'erreurs' => ['Email ou numéro d\'ordre déjà utilisé.']];
            }
            throw $ex;
        }
        return ['ok' => true, 'id' => $id];
    }

    public static function dossier_diplomes(): string
    {
        return __DIR__ . '/../storage/diplomes';
    }

    // le diplôme est rangé hors du dossier public/, seul l'admin peut le télécharger
    private static function enregistrer_diplome(array $f): array
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [null, 'Le diplôme est obligatoire (PDF, JPG ou PNG).'];
        }
        if ($f['size'] > 2 * 1024 * 1024) {
            return [null, 'Le diplôme est trop lourd (2 Mo maximum).'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensions[$mime])) {
            return [null, 'Format du diplôme non accepté (PDF, JPG ou PNG).'];
        }

        $dossier = self::dossier_diplomes();
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        $nom = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dossier . '/' . $nom)) {
            return [null, "Impossible d'enregistrer le diplôme."];
        }
        return [$nom, null];
    }
}
