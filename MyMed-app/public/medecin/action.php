<?php
// Traitement des formulaires du médecin (décision, disponibilité domicile, encaissement)
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('medecin');

if (!est_post()) {
    rediriger('medecin/index.php');
}
csrf_verifier();

$id = (int) $user['id'];
$action = $_POST['action'] ?? '';

if ($action === 'decision') {
    $res = RendezVous::decider((int) ($_POST['rdv_id'] ?? 0), $id, $_POST['decision'] ?? '');
    if ($res['ok']) {
        flash('succes', ($_POST['decision'] === 'accepte') ? 'Demande acceptée, le patient est prévenu.' : 'Demande refusée, le créneau est de nouveau libre.');
    } else {
        flash('erreur', $res['message']);
    }
}

if ($action === 'dispo_domicile') {
    $actif = !empty($_POST['actif']);
    if (Medecin::definir_dispo_domicile($id, $actif)) {
        flash('succes', $actif ? 'Tu es maintenant disponible pour les visites à domicile.' : 'Visites à domicile désactivées.');
    } else {
        flash('erreur', "Tu n'as pas activé les visites à domicile sur ton profil.");
    }
}

if ($action === 'encaisser') {
    $res = RendezVous::encaisser_sur_place((int) ($_POST['rdv_id'] ?? 0), $id);
    flash($res['ok'] ? 'succes' : 'erreur', $res['ok'] ? 'Paiement enregistré.' : $res['message']);
}

rediriger('medecin/index.php');
