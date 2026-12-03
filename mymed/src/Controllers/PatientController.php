<?php

require_once __DIR__ . '/../Helpers/auth.php';
require_once __DIR__ . '/../Models/PatientModel.php';

class PatientController
{
    private PatientModel $model;

    public function __construct()
    {
        $this->model = new PatientModel();
    }

    public function suggestSpecialtyFromSymptoms(string $text): ?string
    {
        $t = mb_strtolower($text);

        if (str_contains($t, 'coeur') || str_contains($t, 'cœur') || str_contains($t, 'thorax') || str_contains($t, 'palpitation') || str_contains($t, 'tension')) {
            return 'Cardiologue';
        }
        if (str_contains($t, 'bébé') || str_contains($t, 'enfant') || str_contains($t, 'nourrisson') || str_contains($t, 'pédiatr')) {
            return 'Pédiatre';
        }
        if (str_contains($t, 'fièvre') || str_contains($t, 'fievre') || str_contains($t, 'toux') || str_contains($t, 'grippe') || str_contains($t, 'gorge') || str_contains($t, 'général')) {
            return 'Médecin Généraliste';
        }

        return null;
    }

    public function dashboard(): void
    {
        $user  = requireRole(['patient']);
        $flash = pullFlash();
        $token = csrfToken();

        $query      = trim($_GET['q'] ?? '');
        $specialite = trim($_GET['specialite'] ?? '');
        $mode       = trim($_GET['mode'] ?? '');
        $onlyHome   = !empty($_GET['domicile_dispo']);

        $suggestedSpecialty = null;
        if ($query !== '' && $specialite === '') {
            $suggestedSpecialty = $this->model->searchDoctors($query) ? $this->suggestSpecialtyFromSymptoms($query) : $this->suggestSpecialtyFromSymptoms($query);
            if ($suggestedSpecialty !== null) {
                $specialite = $suggestedSpecialty;
            }
        }

        $specialties   = $this->model->getSpecialties();
        $doctors       = $this->model->searchDoctors($query, $specialite, $mode, $onlyHome);
        $consultations = $this->model->getPatientConsultations((int) $user['id']);

        require __DIR__ . '/../../views/patient/dashboard.php';
    }

    public function book(): void
    {
        $user = requireRole(['patient']);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?route=patient_dashboard');
            exit;
        }

        if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
            setFlash('err', 'Jeton de sécurité invalide.');
            header('Location: index.php?route=patient_dashboard');
            exit;
        }

        $doctorId = (int) ($_POST['medecin_id'] ?? 0);
        $mode     = ($_POST['mode'] ?? 'cabinet') === 'domicile' ? 'domicile' : 'cabinet';
        $symptomes = trim($_POST['symptomes_motif'] ?? '');
        $dateRaw  = trim($_POST['date_consultation'] ?? '');
        $adresse  = trim($_POST['adresse_visite'] ?? '');
        $methode  = $_POST['methode_paiement'] ?? 'carte_bancaire';

        $doctor = $this->model->findDoctorById($doctorId);
        if (!$doctor || $symptomes === '' || $dateRaw === '') {
            setFlash('warn', 'Veuillez choisir un praticien valide, indiquer vos symptômes et une date.');
            header('Location: index.php?route=patient_dashboard');
            exit;
        }

        if ($mode === 'domicile' && (int) $doctor['dispo_domicile'] !== 1) {
            setFlash('err', 'Ce praticien n\'est pas disponible pour les visites à domicile.');
            header('Location: index.php?route=patient_dashboard');
            exit;
        }

        if ($mode === 'domicile' && $adresse === '') {
            setFlash('warn', 'Veuillez indiquer votre adresse de visite à domicile.');
            header('Location: index.php?route=patient_dashboard');
            exit;
        }

        $montant = $mode === 'domicile'
            ? (float) $doctor['tarif_domicile']
            : (float) $doctor['tarif_cabinet'];

        $dateSql = str_replace('T', ' ', $dateRaw);
        if (strlen($dateSql) === 16) {
            $dateSql .= ':00';
        }

        try {
            $this->model->bookConsultationWithPayment([
                'patient_id'        => (int) $user['id'],
                'medecin_id'        => $doctorId,
                'mode'              => $mode,
                'symptomes_motif'   => $symptomes,
                'adresse_visite'    => $mode === 'domicile' ? $adresse : $doctor['adresse_cabinet'],
                'lat_patient'       => is_numeric($_POST['lat_patient'] ?? null) ? (float) $_POST['lat_patient'] : null,
                'lng_patient'       => is_numeric($_POST['lng_patient'] ?? null) ? (float) $_POST['lng_patient'] : null,
                'montant'           => $montant,
                'date_consultation' => $dateSql,
                'methode_paiement'  => in_array($methode, ['carte_bancaire', 'especes_domicile', 'portefeuille'], true) ? $methode : 'carte_bancaire',
            ]);

            setFlash('ok', 'Consultation réservée et paiement confirmé (' . number_format($montant, 0) . ' DH).');
        } catch (Throwable $e) {
            setFlash('err', 'Erreur lors de la réservation : ' . $e->getMessage());
        }

        header('Location: index.php?route=patient_dashboard');
        exit;
    }
}