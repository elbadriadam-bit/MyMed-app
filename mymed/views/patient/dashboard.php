<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Patient — MyMed</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <a href="index.php?route=patient_dashboard" class="brand">
            <span class="brand-badge">+</span>
            <span>MyMed • Espace Patient</span>
        </a>
        <div style="display:flex; align-items:center; gap:0.75rem;">
            <span class="badge badge-info"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
            <a href="index.php?route=logout" class="btn btn-ghost">Déconnexion</a>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="card" style="margin-bottom:1.25rem; border-left:4px solid var(--primary);">
                <span class="badge badge-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <!-- 1. RECHERCHE INTELLIGENTE & FILTRAGE -->
        <section class="card" style="margin-bottom:1.75rem;">
            <h1 style="font-size:1.55rem; margin-bottom:0.35rem;">Trouver un médecin disponible</h1>
            <p class="lead" style="margin-bottom:1rem;">
                Décrivez vos symptômes (ex. : <em>fièvre</em>, <em>douleur au cœur</em>, <em>enfant</em>) ou filtrez par spécialité et mode de consultation.
            </p>

            <?php if (!empty($suggestedSpecialty)): ?>
                <div style="margin-bottom:1rem;">
                    <span class="badge badge-info">Spécialité suggérée selon vos symptômes : <?= htmlspecialchars($suggestedSpecialty) ?></span>
                </div>
            <?php endif; ?>

            <form method="get" action="index.php" class="grid-3" style="margin-top:0; align-items:end;">
                <input type="hidden" name="route" value="patient_dashboard">
                <div class="field">
                    <label for="q">Symptômes, mot-clé ou ville</label>
                    <input id="q" name="q" type="text" value="<?= htmlspecialchars($query) ?>" placeholder="Ex. : fièvre, Tanger...">
                </div>
                <div class="field">
                    <label for="specialite">Spécialité</label>
                    <select id="specialite" name="specialite" style="width:100%; padding:0.62rem 0.8rem; border:1px solid var(--border); border-radius:10px;">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($specialties as $sp): ?>
                            <option value="<?= htmlspecialchars($sp) ?>" <?= $specialite === $sp ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sp) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="mode">Mode souhaité</label>
                    <select id="mode" name="mode" style="width:100%; padding:0.62rem 0.8rem; border:1px solid var(--border); border-radius:10px;">
                        <option value="">Cabinet ou Domicile</option>
                        <option value="domicile" <?= $mode === 'domicile' ? 'selected' : '' ?>>Visite à domicile</option>
                        <option value="cabinet" <?= $mode === 'cabinet' ? 'selected' : '' ?>>Consultation au cabinet</option>
                    </select>
                </div>
                <div class="field" style="display:flex; align-items:center; gap:0.5rem;">
                    <input id="domicile_dispo" name="domicile_dispo" type="checkbox" value="1" <?= $onlyHome ? 'checked' : '' ?> style="width:auto;">
                    <label for="domicile_dispo" style="margin:0;">Disponible à domicile maintenant</label>
                </div>
                <div class="field" style="display:flex; gap:0.5rem;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">Rechercher</button>
                    <a href="index.php?route=patient_dashboard" class="btn btn-ghost">Réinitialiser</a>
                </div>
            </form>
        </section>

        <!-- 2. LISTE DES PRATICIENS & RÉSERVATION + PAIEMENT (<<include>>) -->
        <section style="margin-bottom:2rem;">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Praticiens adaptés (<?= count($doctors) ?>)</h2>
            <?php if (empty($doctors)): ?>
                <div class="card"><p class="lead" style="margin:0;">Aucun praticien ne correspond à vos critères.</p></div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($doctors as $doc): ?>
                        <article class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
                            <div>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.5rem;">
                                    <span class="badge badge-info"><?= htmlspecialchars($doc['specialite']) ?></span>
                                    <span class="badge badge-ok">★ <?= number_format((float) $doc['note_moyenne'], 1) ?></span>
                                </div>
                                <h3 style="font-size:1.1rem; margin-bottom:0.2rem;">
                                    <?= htmlspecialchars($doc['prenom'] . ' ' . $doc['nom']) ?>
                                </h3>
                                <p style="color:var(--text-muted); font-size:0.86rem; margin-bottom:0.5rem;">
                                    <?= htmlspecialchars($doc['ville']) ?> • <?= htmlspecialchars($doc['adresse_cabinet']) ?>
                                </p>
                                <p style="font-size:0.85rem; margin-bottom:0.65rem;">
                                    Langues : <strong><?= htmlspecialchars($doc['langues']) ?></strong><br>
                                    Domicile :
                                    <?php if ((int) $doc['dispo_domicile'] === 1): ?>
                                        <span class="badge badge-ok">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge badge-warn">Indisponible</span>
                                    <?php endif; ?>
                                </p>
                                <p style="font-size:0.9rem; font-weight:700; color:var(--teal); margin-bottom:0.9rem;">
                                    Cabinet : <?= number_format((float) $doc['tarif_cabinet'], 0) ?> DH •
                                    Domicile : <?= number_format((float) $doc['tarif_domicile'], 0) ?> DH
                                </p>
                            </div>

                            <details style="border-top:1px solid var(--border); padding-top:0.75rem;">
                                <summary class="btn btn-primary" style="width:100%; list-style:none;">
                                    Réserver &amp; Payer
                                </summary>
                                <form method="post" action="index.php?route=patient_book" style="margin-top:0.85rem;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                                    <input type="hidden" name="medecin_id" value="<?= (int) $doc['id'] ?>">

                                    <div class="field">
                                        <label>Mode de consultation</label>
                                        <select name="mode" style="width:100%; padding:0.55rem; border:1px solid var(--border); border-radius:10px;">
                                            <option value="cabinet">Cabinet (<?= number_format((float) $doc['tarif_cabinet'], 0) ?> DH)</option>
                                            <?php if ((int) $doc['dispo_domicile'] === 1): ?>
                                                <option value="domicile">Domicile (<?= number_format((float) $doc['tarif_domicile'], 0) ?> DH)</option>
                                            <?php endif; ?>
                                        </select>
                                    </div>

                                    <div class="field">
                                        <label>Date et heure souhaitées</label>
                                        <input type="datetime-local" name="date_consultation" required>
                                    </div>

                                    <div class="field">
                                        <label>Symptômes / Motif</label>
                                        <input type="text" name="symptomes_motif" placeholder="Ex. : fièvre, douleur..." required>
                                    </div>

                                    <div class="field">
                                        <label>Adresse (si visite à domicile)</label>
                                        <input type="text" name="adresse_visite" placeholder="Ex. : Résidence..., Tanger">
                                    </div>

                                    <div class="field">
                                        <label>Paiement (obligatoire — &lt;&lt;include&gt;&gt;)</label>
                                        <select name="methode_paiement" style="width:100%; padding:0.55rem; border:1px solid var(--border); border-radius:10px;">
                                            <option value="carte_bancaire">Carte bancaire</option>
                                            <option value="portefeuille">Portefeuille MyMed</option>
                                            <option value="especes_domicile">Espèces (à la visite)</option>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn btn-primary" style="width:100%;">Valider la réservation</button>
                                </form>
                            </details>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 3. MES CONSULTATIONS, SUIVI GPS & DOSSIER MÉDICAL (ORDONNANCES) -->
        <section class="card">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Mes consultations &amp; dossier médical numérique</h2>
            <?php if (empty($consultations)): ?>
                <p class="lead" style="margin:0;">Aucune consultation enregistrée pour le moment.</p>
            <?php else: ?>
                <div style="display:grid; gap:1rem;">
                    <?php foreach ($consultations as $c): ?>
                        <div style="border:1px solid var(--border); border-radius:12px; padding:1rem; background:var(--bg-soft);">
                            <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.5rem; margin-bottom:0.4rem;">
                                <strong>
                                    <?= htmlspecialchars($c['medecin_prenom'] . ' ' . $c['medecin_nom']) ?>
                                    (<?= htmlspecialchars($c['specialite']) ?>) —
                                    <?= strtoupper(htmlspecialchars($c['mode'])) ?>
                                </strong>
                                <span class="badge badge-info">Statut : <?= htmlspecialchars($c['statut']) ?></span>
                            </div>
                            <p style="font-size:0.88rem; color:var(--text-muted); margin-bottom:0.4rem;">
                                Date : <?= htmlspecialchars($c['date_consultation']) ?> •
                                Montant : <strong><?= number_format((float) $c['montant'], 0) ?> DH</strong>
                                <?php if (!empty($c['reference_transaction'])): ?>
                                    • Réf. paiement : <code><?= htmlspecialchars($c['reference_transaction']) ?></code>
                                <?php endif; ?>
                            </p>
                            <p style="font-size:0.9rem; margin-bottom:0.4rem;">
                                <strong>Motif / Symptômes :</strong> <?= htmlspecialchars($c['symptomes_motif']) ?>
                            </p>

                            <?php if ($c['mode'] === 'domicile'): ?>
                                <p style="font-size:0.86rem; color:var(--primary-dark); margin-bottom:0.4rem;">
                                    <strong>Suivi GPS (&lt;&lt;extend&gt;&gt;) :</strong>
                                    Visite prévue à <em><?= htmlspecialchars($c['adresse_visite'] ?? 'Adresse patient') ?></em>
                                    (<?= in_array($c['statut'], ['acceptee', 'en_route'], true) ? 'Médecin en cours de suivi / préparation' : 'Suivi actif lors de la prise en charge à domicile' ?>).
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($c['contenu_prescription'])): ?>
                                <div style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:0.75rem; margin-top:0.5rem;">
                                    <strong style="color:var(--teal);">Ordonnance numérique :</strong><br>
                                    <pre style="white-space:pre-wrap; font-family:inherit; font-size:0.88rem; margin-top:0.25rem;"><?= htmlspecialchars($c['contenu_prescription']) ?></pre>
                                    <?php if (!empty($c['notes_cliniques'])): ?>
                                        <p style="font-size:0.82rem; color:var(--text-muted); margin-top:0.35rem;">
                                            Note médicale : <?= htmlspecialchars($c['notes_cliniques']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>