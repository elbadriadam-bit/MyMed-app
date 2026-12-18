<?php
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('patient');

$id = (int) ($_GET['id'] ?? 0);
$med = Medecin::trouver($id);
if (!$med) {
    flash('erreur', "Ce médecin n'existe pas ou n'est pas disponible.");
    rediriger('patient/index.php');
}

$domicile_possible = $med['visite_domicile'] && $med['dispo_domicile'];
$mode = ($_GET['mode'] ?? '') === 'domicile' ? 'domicile' : 'cabinet';
$info_mode = null;
if ($mode === 'domicile' && !$domicile_possible) {
    $mode = 'cabinet';
    $info_mode = "Ce médecin n'est pas disponible pour les visites à domicile en ce moment.";
}

// la période choisie (message 14 : choisirPeriode(date, heures))
$date = $_GET['date'] ?? date('Y-m-d');
if (!strtotime($date) || $date < date('Y-m-d')) {
    $date = date('Y-m-d');
}
$jours = (int) ($_GET['jours'] ?? 3);
$h_min = $_GET['h_min'] ?? '08:00';
$h_max = $_GET['h_max'] ?? '20:00';

$creneaux = Creneau::chercher($id, $mode, $date, $jours, $h_min, $h_max);
$par_jour = [];
foreach ($creneaux as $c) {
    $par_jour[$c['date_creneau']][] = $c;
}

$avis = Avis::pour_medecin($id, 5);

// adresse déjà connue du patient (pour pré-remplir la visite à domicile)
$st = Database::get()->prepare('SELECT adresse FROM patients WHERE utilisateur_id = ?');
$st->execute([$user['id']]);
$adresse_patient = (string) $st->fetchColumn();

$titre = 'Dr ' . $med['nom'];
require __DIR__ . '/../../templates/header.php';
?>

<p><a href="javascript:history.back()">&larr; Retour aux résultats</a></p>

<div class="carte medecin">
    <div>
        <h1 style="margin-top:0">Dr <?= e($med['prenom'] . ' ' . $med['nom']) ?></h1>
        <div><?= e($med['specialite']) ?> &middot; <?= e($med['langues']) ?></div>
        <?php if ($med['bio']): ?><p><?= e($med['bio']) ?></p><?php endif; ?>
        <div>
            <?php if ($med['nb_avis'] > 0): ?>
                <span class="etoiles"><?= etoiles($med['note']) ?></span> <?= e($med['note']) ?> (<?= (int) $med['nb_avis'] ?> avis)
            <?php else: ?>
                <span class="discret">Pas encore d'avis</span>
            <?php endif; ?>
        </div>
    </div>
    <div><strong><?= prix($med['tarif']) ?></strong></div>
</div>

<?php if ($info_mode): ?><div class="flash info"><?= e($info_mode) ?></div><?php endif; ?>

<form method="get" class="carte">
    <input type="hidden" name="id" value="<?= $id ?>">
    <h2>Choisir une période</h2>

    <div class="choix-mode">
        <label class="case"><input type="radio" name="mode" value="cabinet" <?= $mode === 'cabinet' ? 'checked' : '' ?>> Au cabinet</label>
        <?php if ($domicile_possible): ?>
            <label class="case"><input type="radio" name="mode" value="domicile" <?= $mode === 'domicile' ? 'checked' : '' ?>> À domicile</label>
        <?php endif; ?>
    </div>

    <div class="ligne">
        <div><label for="date">À partir du</label><input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>"></div>
        <div>
            <label for="jours">Sur</label>
            <select id="jours" name="jours">
                <?php foreach ([1 => '1 jour', 3 => '3 jours', 7 => '7 jours', 14 => '14 jours'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $jours === $v ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label for="h_min">Entre</label><input type="time" id="h_min" name="h_min" value="<?= e($h_min) ?>"></div>
        <div><label for="h_max">et</label><input type="time" id="h_max" name="h_max" value="<?= e($h_max) ?>"></div>
    </div>
    <div class="actions"><button type="submit" class="btn sec">Voir les créneaux</button></div>
</form>

<?php if ($mode === 'cabinet'): ?>
    <div class="carte">
        <strong>Cabinet :</strong> <?= e($med['cabinet_adresse']) ?>, <?= e($med['cabinet_ville']) ?>
        <?php $it = lien_itineraire($med['latitude'], $med['longitude']); ?>
        <?php if ($it): ?> &middot; <a href="<?= e($it) ?>" target="_blank" rel="noopener">Itinéraire GPS</a><?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$creneaux): ?>
    <div class="carte">Aucun créneau libre sur cette période. Essaie d'élargir les dates ou les heures.</div>
<?php else: ?>
    <form method="post" action="<?= url('patient/action.php') ?>" class="carte">
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="reserver">
        <input type="hidden" name="medecin_id" value="<?= $id ?>">
        <input type="hidden" name="mode" value="<?= e($mode) ?>">

        <h2>Créneaux disponibles (<?= $mode === 'domicile' ? 'à domicile' : 'au cabinet' ?>)</h2>
        <?php foreach ($par_jour as $jour => $liste): ?>
            <strong><?= e(date_fr($jour)) ?></strong>
            <div class="liste-creneaux">
                <?php foreach ($liste as $c): ?>
                    <label class="creneau">
                        <input type="radio" name="creneau_id" value="<?= $c['id'] ?>" required>
                        <?= e(heure($c['heure_debut'])) ?> - <?= e(heure($c['heure_fin'])) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <label for="motif">Motif de la consultation</label>
        <textarea id="motif" name="motif" maxlength="255" required placeholder="ex : fièvre depuis 2 jours"></textarea>

        <?php if ($mode === 'domicile'): ?>
            <div id="bloc-adresse">
                <label for="adresse">Adresse de la visite</label>
                <input type="text" id="adresse" name="adresse" value="<?= e($adresse_patient) ?>" required>
                <input type="hidden" name="lat" id="lat">
                <input type="hidden" name="lng" id="lng">
                <div class="actions">
                    <button type="button" class="btn sec petit" id="btn-position">Partager ma position</button>
                    <span class="discret" id="etat-position"></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="actions">
            <button type="submit" class="btn">Envoyer la demande</button>
        </div>
        <p class="discret">Le médecin doit accepter ta demande. Le créneau est bloqué en attendant sa réponse.</p>
    </form>
<?php endif; ?>

<?php if ($avis): ?>
    <h2>Derniers avis</h2>
    <?php foreach ($avis as $a): ?>
        <div class="notif">
            <span class="etoiles"><?= etoiles($a['note']) ?></span> <strong><?= e($a['auteur']) ?></strong>
            <?php if ($a['commentaire']): ?><div><?= e($a['commentaire']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
