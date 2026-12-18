<?php
require __DIR__ . '/../../src/bootstrap.php';
Auth::exiger('admin');

if (est_post()) {
    csrf_verifier();
    Statistiques::changer_activation((int) ($_POST['utilisateur_id'] ?? 0), !empty($_POST['actif']));
    flash('succes', 'Compte mis à jour.');
    rediriger('admin/utilisateurs.php');
}

$utilisateurs = Statistiques::lister_utilisateurs();

$titre = 'Utilisateurs';
require __DIR__ . '/../../templates/header.php';
?>

<h1>Utilisateurs</h1>

<table class="liste">
    <tr><th>Nom</th><th>Rôle</th><th>Email</th><th>Inscrit le</th><th>Compte</th></tr>
    <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= e($u['prenom'] . ' ' . $u['nom']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e(date('d/m/Y', strtotime($u['date_creation']))) ?></td>
            <td>
                <?php if ($u['role'] === 'admin'): ?>
                    <span class="discret">-</span>
                <?php else: ?>
                    <form method="post" style="margin:0">
                        <?= csrf_champ() ?>
                        <input type="hidden" name="utilisateur_id" value="<?= $u['id'] ?>">
                        <?php if ($u['actif']): ?>
                            <button type="submit" name="actif" value="0" class="btn sec petit">Désactiver</button>
                        <?php else: ?>
                            <span class="badge ko">Désactivé</span>
                            <button type="submit" name="actif" value="1" class="btn petit">Réactiver</button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
