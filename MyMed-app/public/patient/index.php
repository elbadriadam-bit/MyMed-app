<?php
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('patient');

RendezVous::expirer_anciennes();

$specialites = Medecin::lister_specialites();

$symptomes = trim($_GET['symptomes'] ?? '');
$id_specialite = (int) ($_GET['specialite_id'] ?? 0);
$mode = in_array($_GET['mode'] ?? '', ['cabinet', 'domicile'], true) ? $_GET['mode'] : '';
$recherche = isset($_GET['chercher']);

$suggestions = [];
$resultats = [];
$message = null;

if ($recherche) {
    // étape 1 : trouver la ou les spécialités (choisie directement, ou déduite des symptômes)
    $ids = [];
    if ($symptomes !== '') {
        $suggestions = Medecin::specialites_pour_symptomes($symptomes);
    }
    if ($id_specialite > 0) {
        $ids = [$id_specialite];
    } elseif ($symptomes !== '') {
        $ids = array_column($suggestions, 'id');
        if (!$ids) {
            $message = "Aucun symptôme reconnu dans « " . $symptomes . " ». Essaie un autre mot ou choisis une spécialité dans la liste.";
        }
    }

    // étape 2 : chercher les médecins (si les symptômes n'ont rien donné, on n'affiche rien)
    if ($message === null) {
        $resultats = Medecin::rechercher([
            'specialite_ids'   => $ids,
            'mode'             => $mode,
            'langue'           => trim($_GET['langue'] ?? ''),
            'tarif_max'        => $_GET['tarif_max'] ?? '',
            'dispo_aujourdhui' => !empty($_GET['dispo_aujourdhui']),
            'lat'              => $_GET['lat'] ?? null,
            'lng'              => $_GET['lng'] ?? null,
            'tri'              => $_GET['tri'] ?? '',
        ]);
    }
}

$titre = 'Trouver un médecin';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Trouver un médecin</h1>

<form method="get" class="carte">
    <input type="hidden" name="chercher" value="1">
    <input type="hidden" name="lat" id="lat" value="<?= e($_GET['lat'] ?? '') ?>">
    <input type="hidden" name="lng" id="lng" value="<?= e($_GET['lng'] ?? '') ?>">

    <div class="ligne">
        <div>
            <label for="symptomes">Tes symptômes</label>
            <input type="text" id="symptomes" name="symptomes" value="<?= e($symptomes) ?>" placeholder="ex : fièvre, mal de gorge">
        </div>
        <div>
            <label for="specialite">ou une spécialité</label>
            <select id="specialite" name="specialite_id">
                <option value="0">Toutes</option>
                <?php foreach ($specialites as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $id_specialite === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <label>Mode de consultation</label>
    <div class="choix-mode">
        <label class="case"><input type="radio" name="mode" value="" <?= $mode === '' ? 'checked' : '' ?>> Peu importe</label>
        <label class="case"><input type="radio" name="mode" value="cabinet" <?= $mode === 'cabinet' ? 'checked' : '' ?>> Au cabinet</label>
        <label class="case"><input type="radio" name="mode" value="domicile" <?= $mode === 'domicile' ? 'checked' : '' ?>> À domicile</label>
    </div>

    <div class="ligne">
        <div>
            <label for="langue">Langue</label>
            <input type="text" id="langue" name="langue" value="<?= e($_GET['langue'] ?? '') ?>" placeholder="ex : Anglais">
        </div>
        <div>
            <label for="tarif_max">Tarif maximum (MAD)</label>
            <input type="number" id="tarif_max" name="tarif_max" min="0" step="10" value="<?= e($_GET['tarif_max'] ?? '') ?>">
        </div>
        <div>
            <label for="tri">Trier par</label>
            <select id="tri" name="tri">
                <?php foreach (['' => 'Meilleure note', 'tarif' => 'Tarif', 'distance' => 'Distance (utilise ma position)'] as $val => $lib): ?>
                    <option value="<?= $val ?>" <?= ($_GET['tri'] ?? '') === $val ? 'selected' : '' ?>><?= $lib ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <label class="case"><input type="checkbox" name="dispo_aujourdhui" value="1" <?= !empty($_GET['dispo_aujourdhui']) ? 'checked' : '' ?>> Disponible aujourd'hui</label>

    <div class="actions">
        <button type="submit" class="btn">Rechercher</button>
        <button type="button" class="btn sec" id="btn-position">Utiliser ma position</button>
        <span class="discret" id="etat-position"><?= !empty($_GET['lat']) ? 'Position enregistrée.' : '' ?></span>
    </div>
</form>

<?php if ($recherche): ?>

    <?php if ($message): ?>
        <div class="flash info"><?= e($message) ?></div>
    <?php elseif ($suggestions && $id_specialite === 0): ?>
        <p class="discret">Spécialités suggérées pour « <?= e($symptomes) ?> » :
            <?= e(implode(', ', array_column($suggestions, 'nom'))) ?></p>
    <?php endif; ?>

    <?php if (!$message): ?>
        <h2><?= count($resultats) ?> médecin<?= count($resultats) > 1 ? 's' : '' ?> trouvé<?= count($resultats) > 1 ? 's' : '' ?></h2>
        <?php if (($_GET['tri'] ?? '') === 'distance' && empty($_GET['lat'])): ?>
            <p class="discret">Pour trier par distance, clique d'abord sur « Utiliser ma position ».</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php foreach ($resultats as $m): ?>
        <div class="carte medecin">
            <div>
                <h3>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></h3>
                <div><?= e($m['specialite']) ?> &middot; <?= e($m['langues']) ?></div>
                <div class="discret">
                    <?= e($m['cabinet_adresse'] ?? '') ?><?= $m['cabinet_ville'] ? ', ' . e($m['cabinet_ville']) : '' ?>
                    <?php if ($m['distance_km'] !== null): ?>&middot; à <?= e($m['distance_km']) ?> km<?php endif; ?>
                </div>
                <div>
                    <?php if ($m['nb_avis'] > 0): ?>
                        <span class="etoiles"><?= etoiles($m['note']) ?></span> <?= e($m['note']) ?> (<?= (int) $m['nb_avis'] ?> avis)
                    <?php else: ?>
                        <span class="discret">Pas encore d'avis</span>
                    <?php endif; ?>
                </div>
                <div>
                    <span class="badge neutre">Cabinet</span>
                    <?php if ($m['visite_domicile'] && $m['dispo_domicile']): ?>
                        <span class="badge ok">Visite à domicile disponible</span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <strong><?= prix($m['tarif']) ?></strong>
                <div class="actions">
                    <a class="btn petit" href="<?= url('patient/medecin.php?id=' . $m['id'] . ($mode ? '&mode=' . $mode : '')) ?>">Voir les créneaux</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

<?php endif; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
