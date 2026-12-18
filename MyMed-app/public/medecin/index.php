<?php
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('medecin');
$id = (int) $user['id'];

RendezVous::expirer_anciennes();

$profil = Medecin::trouver($id, false);

$attente = RendezVous::lister_pour_medecin($id, ['en_attente']);
$confirmes = RendezVous::lister_pour_medecin($id, ['confirme']);
$a_encaisser = array_filter(
    RendezVous::lister_pour_medecin($id, ['termine']),
    fn($r) => $r['paiement_statut'] === 'en_attente'
);

$titre = 'Mes demandes';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Dr <?= e($user['prenom'] . ' ' . $user['nom']) ?></h1>

<?php if ($profil['statut_validation'] === 'en_attente'): ?>
    <div class="flash info">Ton profil est en cours de vérification par l'administration. Tu n'apparais pas encore dans les recherches.</div>
<?php elseif ($profil['statut_validation'] === 'rejete'): ?>
    <div class="flash erreur">Ton profil a été rejeté. Motif : <?= e($profil['motif_rejet'] ?: 'non précisé') ?></div>
<?php endif; ?>

<?php if ($profil['visite_domicile']): ?>
    <div class="carte">
        <form method="post" action="<?= url('medecin/action.php') ?>">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="dispo_domicile">
            <input type="hidden" name="actif" value="<?= $profil['dispo_domicile'] ? 0 : 1 ?>">
            Visites à domicile :
            <?php if ($profil['dispo_domicile']): ?>
                <span class="badge ok">Disponible</span>
                <button type="submit" class="btn sec petit">Me mettre indisponible</button>
            <?php else: ?>
                <span class="badge neutre">Indisponible</span>
                <button type="submit" class="btn sec petit">Me mettre disponible</button>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<h2>Demandes en attente (<?= count($attente) ?>)</h2>
<?php if (!$attente): ?><p class="discret">Aucune demande en attente.</p><?php endif; ?>
<?php foreach ($attente as $r): ?>
    <div class="carte">
        <div class="medecin">
            <div>
                <strong><?= e($r['patient_prenom'] . ' ' . $r['patient_nom']) ?></strong>
                <?php if ($r['patient_tel']): ?><span class="discret"> &middot; <?= e($r['patient_tel']) ?></span><?php endif; ?>
                <div><?= e(date_fr($r['date_creneau'])) ?>, <?= e(heure($r['heure_debut'])) ?> - <?= e(heure($r['heure_fin'])) ?>
                    &middot; <?= $r['mode'] === 'domicile' ? 'À domicile' : 'Au cabinet' ?></div>
                <div class="discret">Lieu : <?= e($r['lieu']) ?></div>
                <div>Motif : <?= e($r['motif']) ?></div>
            </div>
            <div class="discret">Demande du <?= e(date('d/m H:i', strtotime($r['date_demande']))) ?></div>
        </div>
        <div class="actions">
            <form method="post" action="<?= url('medecin/action.php') ?>">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="decision">
                <input type="hidden" name="rdv_id" value="<?= $r['id'] ?>">
                <input type="hidden" name="decision" value="accepte">
                <button type="submit" class="btn vert">Accepter</button>
            </form>
            <form method="post" action="<?= url('medecin/action.php') ?>" data-confirmer="Refuser cette demande ?">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="decision">
                <input type="hidden" name="rdv_id" value="<?= $r['id'] ?>">
                <input type="hidden" name="decision" value="refuse">
                <button type="submit" class="btn rouge">Refuser</button>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<h2>Rendez-vous confirmés (<?= count($confirmes) ?>)</h2>
<?php if (!$confirmes): ?><p class="discret">Aucun rendez-vous confirmé.</p><?php endif; ?>
<?php foreach ($confirmes as $r): ?>
    <div class="carte">
        <div class="medecin">
            <div>
                <strong><?= e($r['patient_prenom'] . ' ' . $r['patient_nom']) ?></strong>
                <div><?= e(date_fr($r['date_creneau'])) ?>, <?= e(heure($r['heure_debut'])) ?> - <?= e(heure($r['heure_fin'])) ?>
                    &middot; <?= $r['mode'] === 'domicile' ? 'À domicile' : 'Au cabinet' ?></div>
                <div class="discret">Lieu : <?= e($r['lieu']) ?></div>
                <div>Motif : <?= e($r['motif']) ?></div>
            </div>
            <div>
                <?php if ($r['paiement_statut'] === 'paye'): ?>
                    <span class="badge ok">Payé en ligne</span>
                <?php elseif ($r['mode_paiement'] === 'sur_place'): ?>
                    <span class="badge attente">Paiement sur place</span>
                <?php else: ?>
                    <span class="badge neutre">Paiement non choisi</span>
                <?php endif; ?>
                <div><strong><?= prix($r['montant']) ?></strong></div>
            </div>
        </div>
        <div class="actions">
            <?php $it = $r['mode'] === 'domicile' ? lien_itineraire($r['latitude'], $r['longitude']) : null; ?>
            <?php if ($it): ?>
                <a class="btn sec" href="<?= e($it) ?>" target="_blank" rel="noopener">Itinéraire vers le patient</a>
            <?php endif; ?>
            <a class="btn" href="<?= url('medecin/consultation.php?id=' . $r['id']) ?>">Clôturer la consultation</a>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($a_encaisser): ?>
    <h2>À encaisser (<?= count($a_encaisser) ?>)</h2>
    <?php foreach ($a_encaisser as $r): ?>
        <div class="carte medecin">
            <div>
                <strong><?= e($r['patient_prenom'] . ' ' . $r['patient_nom']) ?></strong>
                &middot; <?= e(date_fr($r['date_creneau'])) ?>
                <div class="discret">Consultation terminée, paiement en attente</div>
            </div>
            <div>
                <strong><?= prix($r['montant']) ?></strong>
                <form method="post" action="<?= url('medecin/action.php') ?>" data-confirmer="Confirmer que le patient a payé sur place ?">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="action" value="encaisser">
                    <input type="hidden" name="rdv_id" value="<?= $r['id'] ?>">
                    <button type="submit" class="btn vert petit">Paiement reçu</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
