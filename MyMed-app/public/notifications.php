<?php
require __DIR__ . '/../src/bootstrap.php';
$user = Auth::exiger();

$notifs = Notification::lister((int) $user['id']);
// on marque tout comme lu après avoir récupéré la liste, pour garder la surbrillance sur cette page
Notification::tout_marquer_lu((int) $user['id']);

$lien = $user['role'] === 'patient' ? 'patient/rendez_vous.php' : 'medecin/index.php';

$titre = 'Notifications';
require __DIR__ . '/../templates/header.php';
?>

<h1>Notifications</h1>

<?php if (!$notifs): ?>
    <p class="discret">Aucune notification pour le moment.</p>
<?php endif; ?>

<?php foreach ($notifs as $n): ?>
    <div class="notif <?= $n['lu'] ? '' : 'nouveau' ?>">
        <?= e($n['message']) ?>
        <div class="discret">
            <?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?>
            <?php if ($n['rdv_id'] && $user['role'] !== 'admin'): ?>
                &middot; <a href="<?= url($lien) ?>">Voir</a>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
