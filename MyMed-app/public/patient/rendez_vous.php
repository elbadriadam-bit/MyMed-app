<?php
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('patient');

// pas de cron obligatoire : on fait expirer les vieilles demandes à chaque affichage
RendezVous::expirer_anciennes();

$liste = RendezVous::lister_pour_patient((int) $user['id']);

$titre = 'Mes rendez-vous';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Mes rendez-vous</h1>

<?php if (!$liste): ?>
    <div class="carte">
        Tu n'as aucun rendez-vous pour l'instant.
        <a href="<?= url('patient/index.php') ?>">Trouver un médecin</a>
    </div>
<?php endif; ?>

<?php foreach ($liste as $r): ?>
    <?php
    [$libelle, $classe] = statut_rdv($r['statut']);
    $a_payer = in_array($r['statut'], ['confirme', 'termine'], true) && $r['paiement_statut'] === 'en_attente';
    ?>
    <div class="carte">
        <div class="medecin">
            <div>
                <h3>Dr <?= e($r['med_prenom'] . ' ' . $r['med_nom']) ?> <span class="discret">(<?= e($r['specialite']) ?>)</span></h3>
                <div>
                    <strong><?= e(date_fr($r['date_creneau'])) ?></strong>
                    de <?= e(heure($r['heure_debut'])) ?> à <?= e(heure($r['heure_fin'])) ?>
                    &middot; <?= $r['mode'] === 'domicile' ? 'À domicile' : 'Au cabinet' ?>
                </div>
                <div class="discret">Lieu : <?= e($r['lieu']) ?></div>
                <div class="discret">Motif : <?= e($r['motif']) ?></div>
            </div>
            <div>
                <span class="badge <?= e($classe) ?>"><?= e($libelle) ?></span>
                <div><strong><?= prix($r['montant']) ?></strong></div>
                <div class="discret">
                    <?php if ($r['paiement_statut'] === 'paye'): ?>
                        Payé<?= $r['mode_paiement'] === 'en_ligne' ? ' en ligne' : ' sur place' ?>
                    <?php elseif ($r['mode_paiement'] === 'sur_place'): ?>
                        À payer sur place
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($r['statut'] === 'en_attente'): ?>
            <p class="discret">Demande envoyée, le médecin n'a pas encore répondu.</p>
        <?php endif; ?>

        <?php if ($r['statut'] === 'refuse' && $r['notes_medecin']): ?>
            <p class="discret">Message du médecin : <?= e($r['notes_medecin']) ?></p>
        <?php endif; ?>

        <?php if ($r['statut'] === 'confirme'): ?>
            <p>Le médecin a accepté ta demande.</p>
        <?php endif; ?>

        <?php if ($r['ordonnance']): ?>
            <div class="carte" style="background:#f8fafc">
                <strong>Ordonnance</strong>
                <div style="white-space:pre-wrap"><?= e($r['ordonnance']) ?></div>
            </div>
        <?php endif; ?>

        <div class="actions">
            <?php if ($a_payer && $r['mode_paiement'] !== 'sur_place'): ?>
                <a class="btn vert" href="<?= url('patient/paiement.php?id=' . $r['id']) ?>">Payer</a>
            <?php elseif ($a_payer): ?>
                <a class="btn sec" href="<?= url('patient/paiement.php?id=' . $r['id']) ?>">Payer en ligne finalement</a>
            <?php endif; ?>

            <?php if ($r['statut'] === 'confirme' && $r['mode'] === 'cabinet'): ?>
                <?php $it = lien_itineraire($r['latitude'], $r['longitude']); ?>
                <?php if ($it): ?>
                    <a class="btn sec" href="<?= e($it) ?>" target="_blank" rel="noopener">Itinéraire</a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (in_array($r['statut'], ['en_attente', 'confirme'], true) && $r['paiement_statut'] !== 'paye'): ?>
                <form method="post" action="<?= url('patient/action.php') ?>" data-confirmer="Annuler ce rendez-vous ?">
                    <?= csrf_champ() ?>
                    <input type="hidden" name="action" value="annuler">
                    <input type="hidden" name="rdv_id" value="<?= $r['id'] ?>">
                    <button type="submit" class="btn rouge">Annuler</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (in_array($r['statut'], ['termine', 'paye'], true) && !$r['avis_id']): ?>
            <form method="post" action="<?= url('patient/action.php') ?>" style="margin-top:12px">
                <?= csrf_champ() ?>
                <input type="hidden" name="action" value="avis">
                <input type="hidden" name="rdv_id" value="<?= $r['id'] ?>">
                <strong>Donner mon avis</strong>
                <div class="ligne">
                    <div>
                        <label for="note<?= $r['id'] ?>">Note</label>
                        <select id="note<?= $r['id'] ?>" name="note">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>"><?= $i ?> / 5</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label for="com<?= $r['id'] ?>">Commentaire (optionnel)</label>
                        <input type="text" id="com<?= $r['id'] ?>" name="commentaire" maxlength="500">
                    </div>
                </div>
                <div class="actions"><button type="submit" class="btn petit">Envoyer l'avis</button></div>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
