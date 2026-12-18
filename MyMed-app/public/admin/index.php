<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::exiger('admin');

RendezVous::expirer_anciennes();
$s = Statistiques::tableau_de_bord();

$titre = 'Statistiques';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Tableau de bord</h1>

<?php if ($s['medecins_en_attente'] > 0): ?>
    <div class="flash info">
        <?= $s['medecins_en_attente'] ?> médecin(s) attendent une validation.
        <a href="<?= url('admin/medecins.php') ?>">Voir les inscriptions</a>
    </div>
<?php endif; ?>

<div class="grille">
    <div class="carte"><div class="chiffre"><?= $s['nb_patients'] ?></div>patients actifs</div>
    <div class="carte"><div class="chiffre"><?= $s['nb_medecins'] ?></div>médecins validés</div>
    <div class="carte"><div class="chiffre"><?= $s['consultations'] ?></div>consultations effectuées</div>
    <div class="carte"><div class="chiffre"><?= prix($s['volume']) ?></div>volume financier (paiements réussis)</div>
</div>

<div class="grille">
    <div class="carte">
        <h2>Rendez-vous par statut</h2>
        <?php if (!$s['rdv_par_statut']): ?><p class="discret">Rien pour l'instant.</p><?php endif; ?>
        <table class="liste">
            <?php foreach ($s['rdv_par_statut'] as $statut => $nb): ?>
                <?php [$lib, $cl] = statut_rdv($statut); ?>
                <tr><td><span class="badge <?= e($cl) ?>"><?= e($lib) ?></span></td><td><?= (int) $nb ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="carte">
        <h2>Cabinet / domicile</h2>
        <table class="liste">
            <tr><td>Au cabinet</td><td><?= (int) ($s['par_mode']['cabinet'] ?? 0) ?></td></tr>
            <tr><td>À domicile</td><td><?= (int) ($s['par_mode']['domicile'] ?? 0) ?></td></tr>
        </table>
        <p class="discret">Consultations terminées ou payées.</p>
    </div>
</div>

<div class="grille">
    <div class="carte">
        <h2>Zones les plus demandées</h2>
        <?php if (!$s['zones']): ?><p class="discret">Pas encore de données.</p><?php endif; ?>
        <table class="liste">
            <?php foreach ($s['zones'] as $z): ?>
                <tr><td><?= e($z['ville']) ?></td><td><?= (int) $z['nb'] ?> demandes</td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="carte">
        <h2>Spécialités les plus demandées</h2>
        <?php if (!$s['specialites']): ?><p class="discret">Pas encore de données.</p><?php endif; ?>
        <table class="liste">
            <?php foreach ($s['specialites'] as $sp): ?>
                <tr><td><?= e($sp['nom']) ?></td><td><?= (int) $sp['nb'] ?> demandes</td></tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="carte">
        <h2>Consultations par mois</h2>
        <?php if (!$s['par_mois']): ?><p class="discret">Pas encore de données.</p><?php endif; ?>
        <table class="liste">
            <?php foreach ($s['par_mois'] as $m): ?>
                <tr><td><?= e($m['mois']) ?></td><td><?= (int) $m['nb'] ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
