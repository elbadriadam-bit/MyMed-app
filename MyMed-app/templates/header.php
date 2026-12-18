<?php
// variables attendues : $titre (optionnel)
$u = Auth::utilisateur();
$nb_notifs = $u ? Notification::compter_non_lues((int) $u['id']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Accueil') ?> - MyMed</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="entete">
    <div class="conteneur barre">
        <a class="logo" href="<?= url('index.php') ?>">My<span>Med</span></a>
        <nav class="menu">
            <?php if (!$u): ?>
                <a href="<?= url('connexion.php') ?>">Connexion</a>
                <a href="<?= url('inscription.php?type=patient') ?>">Inscription patient</a>
                <a href="<?= url('inscription.php?type=medecin') ?>">Espace médecin</a>
            <?php elseif ($u['role'] === 'patient'): ?>
                <a href="<?= url('patient/index.php') ?>">Trouver un médecin</a>
                <a href="<?= url('patient/rendez_vous.php') ?>">Mes rendez-vous</a>
            <?php elseif ($u['role'] === 'medecin'): ?>
                <a href="<?= url('medecin/index.php') ?>">Mes demandes</a>
                <a href="<?= url('medecin/creneaux.php') ?>">Mes créneaux</a>
            <?php else: ?>
                <a href="<?= url('admin/index.php') ?>">Statistiques</a>
                <a href="<?= url('admin/medecins.php') ?>">Médecins</a>
                <a href="<?= url('admin/utilisateurs.php') ?>">Utilisateurs</a>
                <a href="<?= url('admin/avis.php') ?>">Avis</a>
            <?php endif; ?>

            <?php if ($u): ?>
                <a href="<?= url('notifications.php') ?>">Notifications<?php if ($nb_notifs): ?> <span class="pastille"><?= $nb_notifs ?></span><?php endif; ?></a>
                <form method="post" action="<?= url('deconnexion.php') ?>" class="form-menu">
                    <?= csrf_champ() ?>
                    <button type="submit" class="lien"><?= e($u['prenom']) ?> (déconnexion)</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="conteneur">
<?php foreach (flash_recuperer() as $f): ?>
    <div class="flash <?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
