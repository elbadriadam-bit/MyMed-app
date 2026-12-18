<?php
// Gestion du planning : ajouter une plage horaire, supprimer un créneau libre
require __DIR__ . '/../../src/bootstrap.php';
$user = Auth::exiger('medecin');
$id = (int) $user['id'];

$profil = Medecin::trouver($id, false);

if (est_post()) {
    csrf_verifier();
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $res = Creneau::ajouter_plage(
            $id, $_POST['mode'] ?? 'cabinet', $_POST['date'] ?? '',
            $_POST['debut'] ?? '', $_POST['fin'] ?? '', (int) ($_POST['duree'] ?? 30)
        );
        if ($res['ok']) {
            $msg = $res['crees'] . ' créneau(x) ajouté(s).';
            if ($res['ignores'] > 0) {
                $msg .= ' ' . $res['ignores'] . ' ignoré(s) car déjà existant(s).';
            }
            flash('succes', $msg);
        } else {
            flash('erreur', $res['erreur']);
        }
    }

    if ($action === 'supprimer') {
        if (Creneau::supprimer($id, (int) ($_POST['creneau_id'] ?? 0))) {
            flash('succes', 'Créneau supprimé.');
        } else {
            flash('erreur', 'Impossible de supprimer ce créneau (déjà réservé ?).');
        }
    }
    rediriger('medecin/creneaux.php');
}

$planning = Creneau::planning($id);
$par_jour = [];
foreach ($planning as $c) {
    $par_jour[$c['date_creneau']][] = $c;
}

$titre = 'Mes créneaux';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Mes créneaux</h1>

<form method="post" class="carte">
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="ajouter">
    <h2>Ajouter une plage horaire</h2>
    <p class="discret">Exemple : de 09:00 à 12:00 avec des créneaux de 30 minutes.</p>

    <div class="ligne">
        <div>
            <label for="mode">Mode</label>
            <select id="mode" name="mode">
                <option value="cabinet">Au cabinet</option>
                <?php if ($profil['visite_domicile']): ?><option value="domicile">À domicile</option><?php endif; ?>
            </select>
        </div>
        <div><label for="date">Date</label><input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" required></div>
        <div><label for="debut">De</label><input type="time" id="debut" name="debut" required></div>
        <div><label for="fin">À</label><input type="time" id="fin" name="fin" required></div>
        <div><label for="duree">Durée (min)</label><input type="number" id="duree" name="duree" value="30" min="15" max="240" step="15"></div>
    </div>
    <div class="actions"><button type="submit" class="btn">Ajouter</button></div>
</form>

<h2>Planning à venir</h2>
<?php if (!$planning): ?><p class="discret">Aucun créneau pour l'instant.</p><?php endif; ?>

<?php foreach ($par_jour as $jour => $liste): ?>
    <div class="carte">
        <strong><?= e(date_fr($jour)) ?></strong>
        <table class="liste" style="margin-top:8px">
            <?php foreach ($liste as $c): ?>
                <tr>
                    <td style="width:130px"><?= e(heure($c['heure_debut'])) ?> - <?= e(heure($c['heure_fin'])) ?></td>
                    <td style="width:100px"><?= $c['mode'] === 'domicile' ? 'Domicile' : 'Cabinet' ?></td>
                    <td>
                        <?php if ($c['statut'] === 'libre'): ?>
                            <span class="badge ok">Libre</span>
                        <?php elseif ($c['rdv_id']): ?>
                            <?php [$lib, $cl] = statut_rdv($c['rdv_statut']); ?>
                            <span class="badge <?= e($cl) ?>"><?= e($lib) ?></span>
                            <?= e($c['patient_prenom'] . ' ' . $c['patient_nom']) ?>
                        <?php else: ?>
                            <span class="badge neutre"><?= e($c['statut']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="width:90px">
                        <?php if ($c['statut'] === 'libre'): ?>
                            <form method="post" style="margin:0">
                                <?= csrf_champ() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="creneau_id" value="<?= $c['id'] ?>">
                                <button type="submit" class="btn rouge petit">Supprimer</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
