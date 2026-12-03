<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Médecin — MyMed</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <a href="index.php?route=medecin_dashboard" class="brand">
            <span class="brand-badge">+</span>
            <span>MyMed • Espace Médecin</span>
        </a>
        <div style="display:flex; align-items:center; gap:0.75rem;">
            <span class="badge badge-ok"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
            <a href="index.php?route=logout" class="btn btn-ghost">Déconnexion</a>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="card" style="margin-bottom:1.25rem; border-left:4px solid var(--teal);">
                <span class="badge badge-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <!-- 1. PROFIL, VALIDATION & STATUT VISITE À DOMICILE -->
        <section class="hero" style="margin-bottom:2rem;">
            <div class="card">
                <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.6rem;">
                    <span class="badge badge-info"><?= htmlspecialchars($profile['specialite'] ?? 'Médecin') ?></span>
                    <?php if (!empty($profile['est_valide'])): ?>
                        <span class="badge badge-ok">Profil validé • Ordre <?= htmlspecialchars($profile['num_ordre'] ?? '') ?></span>
                    <?php else: ?>
                        <span class="badge badge-warn">En attente de validation Admin</span>
                    <?php endif; ?>
                </div>
                <h1 style="font-size:1.55rem;"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h1>
                <p class="lead" style="margin-bottom:0.5rem;">
                    Cabinet : <strong><?= htmlspecialchars($profile['adresse_cabinet'] ?? '') ?></strong> (<?= htmlspecialchars($profile['ville'] ?? '') ?>)
                </p>
                <p style="font-size:0.9rem; font-weight:600; color:var(--teal);">
                    Tarif Cabinet : <?= number_format((float) ($profile['tarif_cabinet'] ?? 0), 0) ?> DH •
                    Tarif Domicile : <?= number_format((float) ($profile['tarif_domicile'] ?? 0), 0) ?> DH
                </p>
            </div>

            <div class="card">
                <h2 style="font-size:1.15rem; margin-bottom:0.4rem;">Disponibilité visite à domicile</h2>
                <p style="color:var(--text-muted); font-size:0.86rem; margin-bottom:0.9rem;">
                    Activez ou désactivez en temps réel votre disponibilité pour les déplacements chez les patients.
                </p>
                <form method="post" action="index.php?route=medecin_toggle_domicile">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                    <div class="field" style="display:flex; align-items:center; gap:0.5rem;">
                        <input id="dispo_domicile" type="checkbox" name="dispo_domicile" value="1"
                               <?= !empty($profile['dispo_domicile']) ? 'checked' : '' ?> style="width:auto;">
                        <label for="dispo_domicile" style="margin:0;">
                            <?= !empty($profile['dispo_domicile']) ? 'Actuellement disponible à domicile' : 'Actuellement indisponible à domicile' ?>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Mettre à jour le statut</button>
                </form>
            </div>
        </section>

        <!-- 2. DEMANDES DE CONSULTATION, NAVIGATION GPS & ORDONNANCES -->
        <section class="card">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Demandes &amp; consultations (<?= count($consultations) ?>)</h2>

            <?php if (empty($consultations)): ?>
                <p class="lead" style="margin:0;">Aucune demande de consultation pour l'instant.</p>
            <?php else: ?>
                <div style="display:grid; gap:1rem;">
                    <?php foreach ($consultations as $c): ?>
                        <div style="border:1px solid var(--border); border-radius:12px; padding:1rem; background:var(--bg-soft);">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.4rem;">
                                <strong>
                                    Patient : <?= htmlspecialchars($c['patient_prenom'] . ' ' . $c['patient_nom']) ?>
                                    (<?= htmlspecialchars($c['patient_email']) ?>) —
                                    <span class="badge badge-info"><?= strtoupper(htmlspecialchars($c['mode'])) ?></span>
                                </strong>
                                <span class="badge badge-warn">Statut : <?= htmlspecialchars($c['statut']) ?></span>
                            </div>

                            <p style="font-size:0.88rem; color:var(--text-muted); margin-bottom:0.4rem;">
                                Date : <?= htmlspecialchars($c['date_consultation']) ?> •
                                Montant : <strong><?= number_format((float) $c['montant'], 0) ?> DH</strong> •
                                Paiement : <strong><?= htmlspecialchars($c['statut_paiement'] ?? 'en_attente') ?></strong>
                            </p>

                            <p style="font-size:0.9rem; margin-bottom:0.5rem;">
                                <strong>Symptômes / Motif :</strong> <?= htmlspecialchars($c['symptomes_motif']) ?>
                            </p>

                            <?php if ($c['mode'] === 'domicile' && !empty($c['adresse_visite'])): ?>
                                <p style="font-size:0.86rem; color:var(--primary-dark); margin-bottom:0.65rem;">
                                    <strong>Adresse de visite :</strong> <?= htmlspecialchars($c['adresse_visite']) ?>
                                    • <a href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($c['adresse_visite']) ?>" target="_blank" rel="noopener">Ouvrir l'itinéraire GPS</a>
                                </p>
                            <?php endif; ?>

                            <!-- Actions Accepter / Refuser / En route / Terminer -->
                            <form method="post" action="index.php?route=medecin_status" style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-bottom:0.75rem;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                                <input type="hidden" name="consultation_id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" name="statut" value="acceptee" class="btn btn-primary" style="padding:0.45rem 0.85rem; font-size:0.84rem;">Accepter</button>
                                <button type="submit" name="statut" value="refusee" class="btn btn-ghost" style="padding:0.45rem 0.85rem; font-size:0.84rem;">Refuser</button>
                                <?php if ($c['mode'] === 'domicile'): ?>
                                    <button type="submit" name="statut" value="en_route" class="btn btn-ghost" style="padding:0.45rem 0.85rem; font-size:0.84rem;">En route (GPS)</button>
                                <?php endif; ?>
                                <button type="submit" name="statut" value="terminee" class="btn btn-ghost" style="padding:0.45rem 0.85rem; font-size:0.84rem;">Marquer terminée</button>
                            </form>

                            <!-- Ordonnance numérique & notes cliniques -->
                            <details style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:0.75rem;">
                                <summary style="font-weight:600; cursor:pointer; color:var(--teal);">
                                    <?= !empty($c['ordonnance_id']) ? 'Modifier l\'ordonnance numérique' : 'Rédiger une ordonnance numérique' ?>
                                </summary>
                                <form method="post" action="index.php?route=medecin_ordonnance" style="margin-top:0.75rem;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                                    <input type="hidden" name="consultation_id" value="<?= (int) $c['id'] ?>">
                                    <div class="field">
                                        <label>Prescription médicale</label>
                                        <textarea name="contenu_prescription" rows="3" style="width:100%; padding:0.6rem; border:1px solid var(--border); border-radius:10px;" required><?= htmlspecialchars($c['contenu_prescription'] ?? '') ?></textarea>
                                    </div>
                                    <div class="field">
                                        <label>Notes cliniques (optionnel)</label>
                                        <input type="text" name="notes_cliniques" value="<?= htmlspecialchars($c['notes_cliniques'] ?? '') ?>" placeholder="Recommandations ou suivi...">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="padding:0.5rem 1rem; font-size:0.86rem;">Enregistrer l'ordonnance</button>
                                </form>
                            </details>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>