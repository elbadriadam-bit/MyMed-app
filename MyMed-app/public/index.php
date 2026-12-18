<?php
require __DIR__ . '/../src/bootstrap.php';

$u = Auth::utilisateur();
if ($u) {
    rediriger(Auth::accueil_du_role($u['role']));
}

$titre = 'Accueil';
require __DIR__ . '/../templates/header.php';
?>

<section class="accueil">
    <h1>Un médecin disponible, au cabinet ou chez vous</h1>
    <p>
        MyMed met en relation les patients et les médecins de Tanger.
        Décris tes symptômes, choisis un médecin, puis une consultation au cabinet ou à domicile.
    </p>
    <a class="btn" href="<?= url('inscription.php?type=patient') ?>">Créer mon compte</a>
    <a class="btn sec" href="<?= url('connexion.php') ?>">Se connecter</a>
</section>

<div class="grille">
    <div class="carte">
        <h3>Patient</h3>
        <p>Recherche par symptômes ou par spécialité, choix du créneau, paiement en ligne ou sur place.</p>
    </div>
    <div class="carte">
        <h3>Médecin</h3>
        <p>Gestion de ton planning, des demandes de consultation et des ordonnances.</p>
        <a href="<?= url('inscription.php?type=medecin') ?>">S'inscrire comme médecin</a>
    </div>
    <div class="carte">
        <h3>Sécurité</h3>
        <p>Chaque médecin est vérifié (diplôme et numéro d'inscription à l'Ordre) avant d'apparaître.</p>
    </div>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
