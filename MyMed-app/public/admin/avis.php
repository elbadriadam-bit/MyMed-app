<?php
// Modération des avis : l'admin peut masquer un avis abusif
require __DIR__ . '/../../src/bootstrap.php';
Auth::exiger('admin');

if (est_post()) {
    csrf_verifier();
    Avis::basculer_visibilite((int) ($_POST['avis_id'] ?? 0));
    flash('succes', "Visibilité de l'avis modifiée.");
    rediriger('admin/avis.php');
}

$avis = Avis::tous();

$titre = 'Modération des avis';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Avis</h1>

<?php if (!$avis): ?><p class="discret">Aucun avis pour l'instant.</p><?php endif; ?>

<?php foreach ($avis as $a): ?>
    <div class="carte medecin">
        <div>
            <span class="etoiles"><?= etoiles((float) $a['note']) ?></span>
            <strong><?= e($a['patient']) ?></strong> sur <?= e($a['medecin']) ?>
            <div><?= $a['commentaire'] ? e($a['commentaire']) : '<span class="discret">(sans commentaire)</span>' ?></div>
            <div class="discret"><?= e(date('d/m/Y', strtotime($a['date_avis']))) ?></div>
        </div>
        <form method="post">
            <?= csrf_champ() ?>
            <input type="hidden" name="avis_id" value="<?= $a['id'] ?>">
            <?php if ($a['visible']): ?>
                <span class="badge ok">Visible</span>
                <button type="submit" class="btn sec petit">Masquer</button>
            <?php else: ?>
                <span class="badge ko">Masqué</span>
                <button type="submit" class="btn petit">Réafficher</button>
            <?php endif; ?>
        </form>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
