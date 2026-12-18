<?php
// Téléchargement d'un diplôme : le fichier est hors du dossier public, donc on passe par ce script
require __DIR__ . '/../../src/bootstrap.php';
Auth::exiger('admin');

$nom = Medecin::fichier_diplome((int) ($_GET['id'] ?? 0));
if (!$nom) {
    http_response_code(404);
    exit('Diplôme introuvable.');
}

// basename() au cas où : on ne sort jamais du dossier des diplômes
$chemin = Auth::dossier_diplomes() . '/' . basename($nom);
if (!is_file($chemin)) {
    http_response_code(404);
    exit('Fichier introuvable.');
}

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
if (!isset($types[$ext])) {
    http_response_code(404);
    exit('Format inconnu.');
}

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($chemin));
header('Content-Disposition: inline; filename="diplome.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
readfile($chemin);
