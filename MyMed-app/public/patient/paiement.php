<?php
// Paiement d'un rendez-vous accepté : en ligne (simulé) ou sur place
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('patient');

$id = (int) ($_GET['id'] ?? $_POST['rdv_id'] ?? 0);
$rdv = RendezVous::trouver($id);

// on vérifie que le rendez-vous appartient bien à ce patient
if (!$rdv || (int) $rdv['patient_id'] !== (int) $user['id']) {
    flash('erreur', 'Rendez-vous introuvable.');
    rediriger('patient/rendez_vous.php');
}

if (est_post()) {
    csrf_verifier();
    $choix = $_POST['choix'] ?? '';

    if ($choix === 'en_ligne') {
        $res = RendezVous::payer_en_ligne($id, (int) $user['id']);
        if ($res['ok']) {
            flash('succes', 'Paiement accepté. Référence : ' . $res['reference']);
        } else {
            flash('erreur', $res['message']);
        }
    } elseif ($choix === 'sur_place') {
        $res = RendezVous::choisir_paiement_sur_place($id, (int) $user['id']);
        flash($res['ok'] ? 'succes' : 'erreur',
            $res['ok'] ? 'Noté : tu régleras la consultation directement auprès du médecin.' : $res['message']);
    }
    rediriger('patient/rendez_vous.php');
}

$a_payer = in_array($rdv['statut'], ['confirme', 'termine'], true) && $rdv['paiement_statut'] === 'en_attente';
if (!$a_payer) {
    flash('info', "Ce rendez-vous n'a rien à payer pour le moment.");
    rediriger('patient/rendez_vous.php');
}

$titre = 'Paiement';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Paiement</h1>

<div class="carte">
    Consultation avec <strong>Dr <?= e($rdv['med_prenom'] . ' ' . $rdv['med_nom']) ?></strong>
    le <?= e(date_fr($rdv['date_creneau'])) ?> à <?= e(heure($rdv['heure_debut'])) ?><br>
    Montant : <strong><?= prix($rdv['montant']) ?></strong>
</div>

<div class="grille">
    <form method="post" class="carte">
        <?= csrf_champ() ?>
        <input type="hidden" name="rdv_id" value="<?= $id ?>">
        <input type="hidden" name="choix" value="en_ligne">
        <h3>Payer en ligne</h3>
        <p class="discret">Paiement simulé pour la démo : aucune carte réelle n'est demandée.</p>
        <button type="submit" class="btn vert">Payer <?= prix($rdv['montant']) ?></button>
    </form>

    <?php if ($rdv['statut'] === 'confirme'): ?>
        <form method="post" class="carte">
            <?= csrf_champ() ?>
            <input type="hidden" name="rdv_id" value="<?= $id ?>">
            <input type="hidden" name="choix" value="sur_place">
            <h3>Payer sur place</h3>
            <p class="discret">Tu règles directement le médecin lors de la consultation.</p>
            <button type="submit" class="btn sec">Choisir le paiement sur place</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
