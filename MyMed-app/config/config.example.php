<?php
// Copie ce fichier en config.php et adapte les valeurs.
// config.php n'est pas versionné (voir .gitignore) pour ne pas pousser nos mots de passe sur GitHub.

return [
    'db' => [
        'host' => 'localhost',
        'nom'  => 'mymed',
        'user' => 'root',
        'mdp'  => '',          // vide par défaut sous XAMPP
    ],

    // Chemin de l'appli dans l'URL.
    //  XAMPP (htdocs/MyMed-app)         -> '/MyMed-app/public'
    //  php -S localhost:8000 -t public  -> ''
    'base_url' => '/MyMed-app/public',

    // une demande sans réponse du médecin expire après ce délai
    'delai_expiration_heures' => 24,

    // si renseigné, seuls les emails de ce domaine peuvent créer un compte patient
    // ex : 'etu.uae.ac.ma' (à vérifier avec l'administration de l'école)
    'domaine_patient' => '',

    // pour tester le cas "paiement refusé" du diagramme de séquence
    'simuler_echec_paiement' => false,
];
