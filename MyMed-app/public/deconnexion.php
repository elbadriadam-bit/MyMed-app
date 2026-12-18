<?php
require __DIR__ . '/../src/bootstrap.php';

if (est_post()) {
    csrf_verifier();
    Auth::deconnecter();
    flash('info', 'Tu es déconnecté.');
}
rediriger('connexion.php');
