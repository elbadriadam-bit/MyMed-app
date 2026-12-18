<?php
require __DIR__ . '/../src/bootstrap.php';

if (Auth::utilisateur()) {
    rediriger('index.php');
}

$erreur = null;
if (est_post()) {
    csrf_verifier();
    $erreur = Auth::connecter($_POST['email'] ?? '', $_POST['mot_de_passe'] ?? '');
    if ($erreur === null) {
        $u = Auth::utilisateur();
        rediriger(Auth::accueil_du_role($u['role']));
    }
}

$titre = 'Connexion';
require __DIR__ . '/../templates/header.php';
?>

<h1>Connexion</h1>

<div class="carte" style="max-width:420px">
    <?php if ($erreur): ?>
        <div class="flash erreur"><?= e($erreur) ?></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_champ() ?>
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>

        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mot_de_passe" required>

        <div class="actions">
            <button type="submit" class="btn">Se connecter</button>
        </div>
    </form>
    <p class="discret">Pas encore de compte ? <a href="<?= url('inscription.php?type=patient') ?>">Inscription patient</a>
        ou <a href="<?= url('inscription.php?type=medecin') ?>">inscription médecin</a>.</p>
</div>

<?php require __DIR__ . '/../templates/footer.php'; ?>
