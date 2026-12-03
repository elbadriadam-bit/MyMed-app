<?php

require_once __DIR__ . '/../Helpers/auth.php';
require_once __DIR__ . '/../Models/MedecinModel.php';

class MedecinController
{
    private MedecinModel $model;

    public function __construct()
    {
        $this->model = new MedecinModel();
    }

    public function dashboard(): void
    {
        $user  = requireRole(['medecin']);
        $flash = pullFlash();
        $token = csrfToken();

        $profile       = $this->model->getProfile((int) $user['id']);
        $consultations = $this->model->getConsultationsForDoctor((int) $user['id']);

        require __DIR__ . '/../../views/medecin/dashboard.php';
    }

    public function toggleDomicile(): void
    {
        $user = requireRole(['medecin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=medecin_dashboard');
            exit;
        }

        $newDispo = !empty($_POST['dispo_domicile']) ? 1 : 0;
        $this->model->toggleHomeAvailability((int) $user['id'], $newDispo);

        setFlash('ok', $newDispo
            ? 'Statut mis à jour : Disponible pour visite à domicile.'
            : 'Statut mis à jour : Visites à domicile désactivées.');
        header('Location: index.php?route=medecin_dashboard');
        exit;
    }

    public function updateStatus(): void
    {
        $user = requireRole(['medecin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=medecin_dashboard');
            exit;
        }

        $consultationId = (int) ($_POST['consultation_id'] ?? 0);
        $statut         = trim($_POST['statut'] ?? '');

        if ($this->model->updateConsultationStatus($consultationId, (int) $user['id'], $statut)) {
            setFlash('ok', 'Statut de la consultation mis à jour (' . $statut . ').');
        } else {
            setFlash('err', 'Impossible de mettre à jour cette consultation.');
        }

        header('Location: index.php?route=medecin_dashboard');
        exit;
    }

    public function savePrescription(): void
    {
        $user = requireRole(['medecin']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Action non autorisée.');
            header('Location: index.php?route=medecin_dashboard');
            exit;
        }

        $consultationId = (int) ($_POST['consultation_id'] ?? 0);
        $contenu        = trim($_POST['contenu_prescription'] ?? '');
        $notes          = trim($_POST['notes_cliniques'] ?? '');

        if ($consultationId <= 0 || $contenu === '') {
            setFlash('warn', 'Veuillez saisir le contenu de l\'ordonnance.');
            header('Location: index.php?route=medecin_dashboard');
            exit;
        }

        if ($this->model->savePrescription($consultationId, (int) $user['id'], $contenu, $notes)) {
            setFlash('ok', 'Ordonnance numérique enregistrée dans le dossier du patient.');
        } else {
            setFlash('err', 'Erreur lors de l\'enregistrement de l\'ordonnance.');
        }

        header('Location: index.php?route=medecin_dashboard');
        exit;
    }
}