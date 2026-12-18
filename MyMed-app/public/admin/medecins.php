<?php
// Validation des médecins (vérification du diplôme et du numéro d'Ordre)
require __DIR__ . '/../../src/bootstrap.php';
Auth::exiger('admin');

if (est_post()) {
    csrf_verifier();
    $id = (int) ($_POST['medecin_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $motif = trim($_POST['motif'] ?? '');

    if ($decision === 'rejete' && $motif === '') {
        flash('erreur', 'Indique un motif de rejet.');
    } elseif (Medecin::changer_validation($id, $decision, $motif)) {
        flash('succes', $decision === 'valide' ? 'Médecin validé.' : 'Médecin rejeté.');
    } else {
        flash('erreur', 'Action impossible.');
    }
    rediriger('admin/medecins.php?onglet=' . urlencode($_POST['onglet'] ?? 'en_attente'));
}

$onglet = $_GET['onglet'] ?? 'en_attente';
if (!in_array($onglet, ['en_attente', 'valide', 'rejete'], true)) {
    $onglet = 'en_attente';
}
$liste = Medecin::lister_par_validation($onglet);

$titre = 'Validation des médecins';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Médecins</h1>

<div class="actions">
    <?php foreach (['en_attente' => 'À valider', 'valide' => 'Validés', 'rejete' => 'Rejetés'] as $cle => $lib): ?>
        <a class="btn petit <?= $onglet === $cle ? '' : 'sec' ?>" href="<?= url('admin/medecins.php?onglet=' . $cle) ?>"><?= $lib ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$liste): ?><p class="discret">Aucun médecin dans cette liste.</p><?php endif; ?>

<?php foreach ($liste as $m): ?>
    <div class="carte">
        <div class="medecin">
            <div>
                <h3>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></h3>
                <div><?= e($m['specialite']) ?> &middot; tarif <?= prix($m['tarif']) ?></div>
                <div>N° d'Ordre : <strong><?= e($m['numero_ordre']) ?></strong></div>
                <div class="discret"><?= e($m['email']) ?><?= $m['telephone'] ? ' &middot; ' . e($m['telephone']) : '' ?></div>
                <div class="discret">Cabinet : <?= e($m['cabinet_adresse'] ?? '-') ?>, <?= e($m['cabinet_ville'] ?? '') ?></div>
                <div class="discret">Inscrit le <?= e(date('d/m/Y', strtotime($m['date_creation']))) ?></div>
                <?php if ($m['motif_rejet']): ?><div>Motif de rejet : <?= e($m['motif_rejet']) ?></div><?php endif; ?>
            </div>
            <div>
                <?php if ($m['diplome_fichier']): ?>
                    <a class="btn sec petit" href="<?= url('admin/diplome.php?id=' . $m['id']) ?>" target="_blank" rel="noopener">Voir le diplôme</a>
                <?php else: ?>
                    <span class="discret">Pas de diplôme</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($onglet !== 'valide'): ?>
            <form method="post" class="actions">
                <?= csrf_champ() ?>
                <input type="hidden" name="medecin_id" value="<?= $m['id'] ?>">
                <input type="hidden" name="onglet" value="<?= e($onglet) ?>">
                <button type="submit" name="decision" value="valide" class="btn vert">Valider</button>
            </form>
        <?php endif; ?>
        <?php if ($onglet !== 'rejete'): ?>
            <form method="post" class="actions">
                <?= csrf_champ() ?>
                <input type="hidden" name="medecin_id" value="<?= $m['id'] ?>">
                <input type="hidden" name="onglet" value="<?= e($onglet) ?>">
                <input type="text" name="motif" placeholder="Motif du rejet" style="max-width:320px">
                <button type="submit" name="decision" value="rejete" class="btn rouge">Rejeter</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
