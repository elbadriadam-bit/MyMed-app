<?php

require_once __DIR__ . '/../Helpers/auth.php';
require_once __DIR__ . '/../Models/AdminModel.php';

class AdminController
{
    private AdminModel $model;

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    public function dashboard(): void
    {
        $user  = requireRole(['admin']);
        $flash = pullFlash();
        $token = csrfToken();

        $kpis     = $this->model->getKpis();
        $doctors  = $this->model->getAllDoctors();
        $users    = $this->model->getAllUsers();
        $moderate = $this->model->getReviewsAndDisputes();

        require __DIR__ . '/../../views/admin/dashboard.php';
    }

    public function validateDoctor(): void
    {
        $user = requireRole(['admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=admin_dashboard');
            exit;
        }

        $doctorId = (int) ($_POST['doctor_id'] ?? 0);
        $valid    = ($_POST['action'] ?? '') === 'approve';

        $this->model->setDoctorValidation($doctorId, $valid);
        setFlash('ok', $valid ? 'Profil médecin validé et activé.' : 'Profil médecin mis en attente.');
        header('Location: index.php?route=admin_dashboard');
        exit;
    }

    public function toggleUserStatus(): void
    {
        $user = requireRole(['admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=admin_dashboard');
            exit;
        }

        $targetId = (int) ($_POST['user_id'] ?? 0);
        $status   = trim($_POST['statut_compte'] ?? '');

        if ($targetId === (int) $user['id']) {
            setFlash('warn', 'Vous ne pouvez pas modifier le statut de votre propre compte administrateur.');
            header('Location: index.php?route=admin_dashboard');
            exit;
        }

        if ($this->model->setUserStatus($targetId, $status)) {
            setFlash('ok', 'Statut utilisateur mis à jour (' . $status . ').');
        } else {
            setFlash('err', 'Impossible de mettre à jour ce compte.');
        }

        header('Location: index.php?route=admin_dashboard');
        exit;
    }

    public function moderateReview(): void
    {
        $user = requireRole(['admin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=admin_dashboard');
            exit;
        }

        $reviewId = (int) ($_POST['review_id'] ?? 0);
        $statut   = trim($_POST['statut_moderation'] ?? '');

        if ($this->model->moderateReview($reviewId, $statut)) {
            setFlash('ok', 'Modération mise à jour (' . $statut . ').');
        } else {
            setFlash('err', 'Erreur lors de la modération.');
        }

        header('Location: index.php?route=admin_dashboard');
        exit;
    }
}