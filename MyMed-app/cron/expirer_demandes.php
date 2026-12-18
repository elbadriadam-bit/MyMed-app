<?php
// Fait expirer les demandes restées sans réponse du médecin (délai dans config.php).
// Pas obligatoire : le site le fait déjà à chaque ouverture des pages patient / médecin / admin.
// Si on veut quand même le lancer à la main ou avec le planificateur de tâches Windows :
//     php cron/expirer_demandes.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Réservé à la ligne de commande.');
}

require __DIR__ . '/../src/bootstrap.php';

$nb = RendezVous::expirer_anciennes();
echo date('d/m/Y H:i') . ' : ' . $nb . " demande(s) expirée(s)\n";
