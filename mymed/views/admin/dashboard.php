<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Back-Office Admin — MyMed</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <a href="index.php?route=admin_dashboard" class="brand">
            <span class="brand-badge">+</span>
            <span>MyMed • Back-Office Admin</span>
        </a>
        <div style="display:flex; align-items:center; gap:0.75rem;">
            <span class="badge badge-warn"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
            <a href="index.php?route=logout" class="btn btn-ghost">Déconnexion</a>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="card" style="margin-bottom:1.25rem; border-left:4px solid var(--primary-dark);">
                <span class="badge badge-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <!-- 1. INDICATEURS CLÉS (KPIs) -->
        <section class="grid-3" style="margin-top:0; margin-bottom:2rem;">
            <div class="card">
                <span class="pill">Utilisateurs</span>
                <h2 style="font-size:1.8rem;"><?= (int) $kpis['total_users'] ?></h2>
                <p class="lead" style="margin:0; font-size:0.86rem;">Dont <?= (int) $kpis['total_doctors'] ?> médecins (<?= (int) $kpis['pending_doctors'] ?> en attente)</p>
            </div>
            <div class="card">
                <span class="pill">Consultations</span>
                <h2 style="font-size:1.8rem;"><?= (int) $kpis['total_consultations'] ?></h2>
                <p class="lead" style="margin:0; font-size:0.86rem;">Revenus payés : <strong><?= number_format((float) $kpis['total_revenue'], 0) ?> DH</strong></p>
            </div>
            <div class="card">
                <span class="pill">Litiges ouverts</span>
                <h2 style="font-size:1.8rem;"><?= (int) $kpis['open_disputes'] ?></h2>
                <p class="lead" style="margin:0; font-size:0.86rem;">Modération &amp; conformité médicale</p>
            </div>
        </section>

        <!-- 2. VALIDATION DES PRATICIENS (DIPLÔMES & N° ORDRE) -->
        <section class="card" style="margin-bottom:2rem;">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Validation des profils médecins</h2>
            <div style="display:grid; gap:0.85rem;">
                <?php foreach ($doctors as $d): ?>
                    <div style="border:1px solid var(--border); border-radius:12px; padding:1rem; background:var(--bg-soft); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem;">
                        <div>
                            <strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong>
                            <span class="badge badge-info"><?= htmlspecialchars($d['specialite']) ?></span>
                            <?php if ((int) $d['est_valide'] === 1): ?>
                                <span class="badge badge-ok">Validé</span>
                            <?php else: ?>
                                <span class="badge badge-warn">En attente</span>
                            <?php endif; ?>
                            <p style="font-size:0.86rem; color:var(--text-muted); margin-top:0.25rem;">
                                N° Ordre : <code><?= htmlspecialchars($d['num_ordre']) ?></code> •
                                Ville : <?= htmlspecialchars($d['ville']) ?> •
                                Email : <?= htmlspecialchars($d['email']) ?>
                            </p>
                        </div>

                        <form method="post" action="index.php?route=admin_validate_doctor" style="display:flex; gap:0.5rem;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                            <input type="hidden" name="doctor_id" value="<?= (int) $d['id'] ?>">
                            <?php if ((int) $d['est_valide'] !== 1): ?>
                                <button type="submit" name="action" value="approve" class="btn btn-primary" style="padding:0.45rem 0.85rem; font-size:0.84rem;">Valider le praticien</button>
                            <?php else: ?>
                                <button type="submit" name="action" value="pending" class="btn btn-ghost" style="padding:0.45rem 0.85rem; font-size:0.84rem;">Mettre en attente</button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. MODÉRATION DES AVIS & LITIGES -->
        <section class="card" style="margin-bottom:2rem;">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Modération des avis &amp; litiges</h2>
            <?php if (empty($moderate)): ?>
                <p class="lead" style="margin:0;">Aucun avis ou litige enregistré pour le moment.</p>
            <?php else: ?>
                <div style="display:grid; gap:0.85rem;">
                    <?php foreach ($moderate as $item): ?>
                        <div style="border:1px solid var(--border); border-radius:12px; padding:1rem; background:var(--bg-soft);">
                            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.35rem;">
                                <strong>
                                    <?= htmlspecialchars($item['auteur_prenom'] . ' ' . $item['auteur_nom']) ?>
                                    (Consultation #<?= (int) $item['consultation_id'] ?>)
                                </strong>
                                <span class="badge <?= (int) $item['est_litige'] === 1 ? 'badge-err' : 'badge-info' ?>">
                                    <?= (int) $item['est_litige'] === 1 ? 'Litige' : 'Avis (' . (int) $item['note'] . '/5)' ?> • <?= htmlspecialchars($item['statut_moderation']) ?>
                                </span>
                            </div>
                            <p style="font-size:0.9rem; margin-bottom:0.65rem;"><?= htmlspecialchars($item['commentaire']) ?></p>
                            <form method="post" action="index.php?route=admin_moderate" style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                                <input type="hidden" name="review_id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" name="statut_moderation" value="publie" class="btn btn-ghost" style="padding:0.4rem 0.75rem; font-size:0.82rem;">Publier</button>
                                <button type="submit" name="statut_moderation" value="en_cours" class="btn btn-ghost" style="padding:0.4rem 0.75rem; font-size:0.82rem;">En cours</button>
                                <button type="submit" name="statut_moderation" value="resolu" class="btn btn-primary" style="padding:0.4rem 0.75rem; font-size:0.82rem;">Marquer résolu</button>
                                <button type="submit" name="statut_moderation" value="masque" class="btn btn-ghost" style="padding:0.4rem 0.75rem; font-size:0.82rem;">Masquer</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 4. GESTION DES COMPTES UTILISATEURS -->
        <section class="card">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Comptes utilisateurs</h2>
            <div style="display:grid; gap:0.65rem;">
                <?php foreach ($users as $u): ?>
                    <div style="border:1px solid var(--border); border-radius:10px; padding:0.75rem 1rem; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                        <div>
                            <strong><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></strong> —
                            <span style="color:var(--text-muted); font-size:0.88rem;"><?= htmlspecialchars($u['email']) ?></span>
                            <span class="badge badge-info"><?= htmlspecialchars($u['role']) ?></span>
                            <span class="badge badge-ok"><?= htmlspecialchars($u['statut_compte']) ?></span>
                        </div>
                        <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                            <form method="post" action="index.php?route=admin_user_status" style="display:flex; gap:0.4rem;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" name="statut_compte" value="actif" class="btn btn-ghost" style="padding:0.35rem 0.7rem; font-size:0.8rem;">Activer</button>
                                <button type="submit" name="statut_compte" value="suspendu" class="btn btn-ghost" style="padding:0.35rem 0.7rem; font-size:0.8rem;">Suspendre</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>