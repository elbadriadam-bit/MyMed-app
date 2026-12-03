<?php

require_once __DIR__ . '/../Helpers/auth.php';
require_once __DIR__ . '/../Models/UserModel.php';

class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit;
        }

        if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Jeton de sécurité invalide. Veuillez réessayer.');
            header('Location: index.php');
            exit;
        }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!isValidInstitutionalEmail($email)) {
            setFlash('err', 'Accès refusé : utilisez uniquement votre e-mail institutionnel ENSA Tanger (@etu.uae.ac.ma).');
            header('Location: index.php');
            exit;
        }

        $user = $this->users->findByEmail($email);

        if (!$user || !password_verify($password, $user['mot_de_passe_hash'])) {
            setFlash('err', 'Identifiants incorrects.');
            header('Location: index.php');
            exit;
        }

        if ($user['statut_compte'] === 'suspendu') {
            setFlash('err', 'Votre compte est suspendu. Contactez l\'administrateur.');
            header('Location: index.php');
            exit;
        }

        startSecureSession();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'            => (int)$user['id'],
            'nom'           => $user['nom'],
            'prenom'        => $user['prenom'],
            'email'         => $user['email'],
            'role'          => $user['role'],
            'statut_compte' => $user['statut_compte'],
        ];

        setFlash('ok', 'Bienvenue, ' . $user['prenom'] . ' ' . $user['nom'] . ' !');
        redirectByRole($user['role']);
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit;
        }

        if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Jeton de sécurité invalide.');
            header('Location: index.php');
            exit;
        }

        $prenom   = trim($_POST['prenom'] ?? '');
        $nom      = trim($_POST['nom'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'patient';

        if ($prenom === '' || $nom === '' || $password === '') {
            setFlash('warn', 'Veuillez remplir tous les champs obligatoires.');
            header('Location: index.php');
            exit;
        }

        if (!isValidInstitutionalEmail($email)) {
            setFlash('err', 'Inscription refusée : seul l\'e-mail institutionnel @etu.uae.ac.ma est autorisé (ex : elbadriadam@etu.uae.ac.ma).');
            header('Location: index.php');
            exit;
        }

        if (strlen($password) < 6) {
            setFlash('warn', 'Le mot de passe doit contenir au moins 6 caractères.');
            header('Location: index.php');
            exit;
        }

        if ($this->users->findByEmail($email)) {
            setFlash('warn', 'Un compte existe déjà avec cet e-mail institutionnel.');
            header('Location: index.php');
            exit;
        }

        $this->users->registerUser([
            'prenom'     => $prenom,
            'nom'        => $nom,
            'email'      => $email,
            'password'   => $password,
            'role'       => $role,
            'telephone'  => $_POST['telephone'] ?? '',
            'specialite' => $_POST['specialite'] ?? 'Médecin Généraliste',
            'num_ordre'  => $_POST['num_ordre'] ?? '',
            'ville'      => 'Tanger',
        ]);

        setFlash('ok', 'Compte institutionnel créé avec succès ! Vous pouvez maintenant vous connecter.');
        header('Location: index.php');
        exit;
    }

    public function logout(): void
    {
        startSecureSession();
        $_SESSION = [];
        session_destroy();

        startSecureSession();
        setFlash('info', 'Vous avez été déconnecté.');
        header('Location: index.php');
        exit;
    }
}