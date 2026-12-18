<?php
// Traitement des formulaires du patient (réserver, annuler, donner un avis)
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('patient');

if (!est_post()) {
    rediriger('patient/index.php');
}
csrf_verifier();

$action = $_POST['action'] ?? '';
$id_patient = (int) $user['id'];

if ($action === 'reserver') {
    $id_medecin = (int) ($_POST['medecin_id'] ?? 0);
    $mode = ($_POST['mode'] ?? '') === 'domicile' ? 'domicile' : 'cabinet';

    // position facultative : on ne garde que des coordonnées valides
    $lat = is_numeric($_POST['lat'] ?? '') && abs($_POST['lat']) <= 90 ? (float) $_POST['lat'] : null;
    $lng = is_numeric($_POST['lng'] ?? '') && abs($_POST['lng']) <= 180 ? (float) $_POST['lng'] : null;
    if ($lat === null || $lng === null) {
        $lat = $lng = null;
    }

    $res = RendezVous::creer_demande(
        $id_patient, $id_medecin, (int) ($_POST['creneau_id'] ?? 0),
        $mode, $_POST['motif'] ?? '', $_POST['adresse'] ?? null, $lat, $lng
    );

    if ($res['ok']) {
        flash('succes', "Demande envoyée : elle est EN ATTENTE de la réponse du médecin. Tu seras notifié.");
        rediriger('patient/rendez_vous.php');
    }
    flash('erreur', $res['message']);
    rediriger("patient/medecin.php?id=$id_medecin&mode=$mode");
}

if ($action === 'annuler') {
    $res = RendezVous::annuler((int) ($_POST['rdv_id'] ?? 0), $id_patient);
    flash($res['ok'] ? 'succes' : 'erreur', $res['ok'] ? 'Rendez-vous annulé.' : $res['message']);
    rediriger('patient/rendez_vous.php');
}

if ($action === 'avis') {
    $erreur = Avis::ajouter((int) ($_POST['rdv_id'] ?? 0), $id_patient, (int) ($_POST['note'] ?? 0), $_POST['commentaire'] ?? '');
    flash($erreur ? 'erreur' : 'succes', $erreur ?: 'Merci pour ton avis.');
    rediriger('patient/rendez_vous.php');
}

rediriger('patient/index.php');
