<?php
// API JSON : recherche de médecins (même critères que la page patient)
// Pensée pour l'application Windows plus tard. Auth par la session (cookie).
require __DIR__ . '/../../src/bootstrap.php';

$u = Auth::utilisateur();
if (!$u || $u['role'] !== 'patient') {
    json_reponse(['erreur' => 'Connexion patient requise.'], 401);
}

$symptomes = trim($_GET['symptomes'] ?? '');
$ids = [];
if ((int) ($_GET['specialite_id'] ?? 0) > 0) {
    $ids = [(int) $_GET['specialite_id']];
} elseif ($symptomes !== '') {
    $ids = array_column(Medecin::specialites_pour_symptomes($symptomes), 'id');
    if (!$ids) {
        json_reponse(['medecins' => []]);
    }
}

$mode = in_array($_GET['mode'] ?? '', ['cabinet', 'domicile'], true) ? $_GET['mode'] : '';

$liste = Medecin::rechercher([
    'specialite_ids'   => $ids,
    'mode'             => $mode,
    'langue'           => trim($_GET['langue'] ?? ''),
    'tarif_max'        => $_GET['tarif_max'] ?? '',
    'dispo_aujourdhui' => !empty($_GET['dispo_aujourdhui']),
    'lat'              => $_GET['lat'] ?? null,
    'lng'              => $_GET['lng'] ?? null,
    'tri'              => $_GET['tri'] ?? '',
]);

json_reponse(['medecins' => $liste]);
