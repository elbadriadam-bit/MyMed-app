<?php
// Fin de consultation : notes + ordonnance éventuelle
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('medecin');

$id = (int) ($_GET['id'] ?? $_POST['rdv_id'] ?? 0);
$rdv = RendezVous::trouver($id);

if (!$rdv || (int) $rdv['medecin_id'] !== (int) $user['id'] || $rdv['statut'] !== 'confirme') {
    flash('erreur', 'Ce rendez-vous ne peut pas être clôturé.');
    rediriger('medecin/index.php');
}

if (est_post()) {
    csrf_verifier();
    $res = RendezVous::terminer($id, (int) $user['id'], $_POST['notes'] ?? '', $_POST['ordonnance'] ?? '');
    if ($res['ok']) {
        flash('succes', 'Consultation clôturée.');
    } else {
        flash('erreur', $res['message']);
    }
    rediriger('medecin/index.php');
}

$titre = 'Clôturer la consultation';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Clôturer la consultation</h1>

<div class="carte">
    Patient : <strong><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></strong><br>
    <?= e(date_fr($rdv['date_creneau'])) ?>, <?= e(heure($rdv['heure_debut'])) ?><br>
    Motif : <?= e($rdv['motif']) ?>
</div>

<form method="post" class="carte">
    <?= csrf_champ() ?>
    <input type="hidden" name="rdv_id" value="<?= $id ?>">

    <label for="notes">Notes (visibles seulement par toi)</label>
    <textarea id="notes" name="notes"></textarea>

    <label for="ordonnance">Ordonnance (optionnel, le patient la verra dans ses rendez-vous)</label>
    <textarea id="ordonnance" name="ordonnance" placeholder="Médicament, dose, durée..."></textarea>

    <div class="actions">
        <button type="submit" class="btn">Terminer la consultation</button>
        <a class="btn sec" href="<?= url('medecin/index.php') ?>">Retour</a>
    </div>
</form>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
