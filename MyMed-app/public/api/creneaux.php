<?php
// API JSON : créneaux libres d'un médecin sur une période
// ex : /api/creneaux.php?medecin_id=4&mode=cabinet&date=2026-12-20&jours=3&h_min=09:00&h_max=18:00
require __DIR__ . '/../../src/bootstrap.php';

$u = Auth::utilisateur();
if (!$u || $u['role'] !== 'patient') {
    json_reponse(['erreur' => 'Connexion patient requise.'], 401);
}

$id = (int) ($_GET['medecin_id'] ?? 0);
if (!Medecin::trouver($id)) {
    json_reponse(['erreur' => 'Médecin introuvable.'], 404);
}

$mode = ($_GET['mode'] ?? '') === 'domicile' ? 'domicile' : 'cabinet';
$date = $_GET['date'] ?? date('Y-m-d');
if (!strtotime($date) || $date < date('Y-m-d')) {
    $date = date('Y-m-d');
}

$creneaux = Creneau::chercher(
    $id, $mode, $date, (int) ($_GET['jours'] ?? 3),
    $_GET['h_min'] ?? '00:00', $_GET['h_max'] ?? '23:59'
);

json_reponse(['medecin_id' => $id, 'mode' => $mode, 'creneaux' => $creneaux]);
