<?php
// Inclus au début de chaque page : config, session, classes.

$fichier_config = __DIR__ . '/../config/config.php';
if (!file_exists($fichier_config)) {
    exit('config/config.php introuvable. Copie config/config.example.php et mets tes identifiants MySQL.');
}
$GLOBALS['config'] = require $fichier_config;

date_default_timezone_set('Africa/Casablanca');

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/Medecin.php';
require_once __DIR__ . '/Creneau.php';
require_once __DIR__ . '/ServicePaiement.php';
require_once __DIR__ . '/RendezVous.php';
require_once __DIR__ . '/Avis.php';
require_once __DIR__ . '/Statistiques.php';
