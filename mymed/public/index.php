<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Helpers/auth.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/PatientController.php';
require_once __DIR__ . '/../src/Controllers/MedecinController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';

startSecureSession();

$route   = $_GET['route'] ?? 'home';
$auth    = new AuthController();
$patient = new PatientController();
$medecin = new MedecinController();
$admin   = new AdminController();

switch ($route) {
    case 'login':
        $auth->login();
        break;

    case 'register':
        $auth->register();
        break;

    case 'logout':
        $auth->logout();
        break;

    case 'patient_dashboard':
        $patient->dashboard();
        exit;

    case 'patient_book':
        $patient->book();
        exit;

    case 'medecin_dashboard':
        $medecin->dashboard();
        exit;

    case 'medecin_toggle_domicile':
        $medecin->toggleDomicile();
        exit;

    case 'medecin_status':
        $medecin->updateStatus();
        exit;

    case 'medecin_ordonnance':
        $medecin->savePrescription();
        exit;

    case 'admin_dashboard':
        $admin->dashboard();
        exit;

    case 'admin_validate_doctor':
        $admin->validateDoctor();
        exit;

    case 'admin_user_status':
        $admin->toggleUserStatus();
        exit;

    case 'admin_moderate':
        $admin->moderateReview();
        exit;

    case 'home':
    default:
        $dbStatus = 'Connectée';
        $dbBadge  = 'badge-ok';
        $medecins = [];
        $flash    = pullFlash();
        $token    = csrfToken();

        try {
            $pdo  = getDbConnection();
            $stmt = $pdo->query("
                SELECT u.prenom, u.nom, p.specialite, p.ville, p.dispo_domicile, p.tarif_cabinet, p.tarif_domicile, p.est_valide
                FROM utilisateurs u
                INNER JOIN profils_medecins p ON p.utilisateur_id = u.id
                WHERE u.role = 'medecin'
            ");
            $medecins = $stmt->fetchAll();
        } catch (Throwable $e) {
            $dbStatus = 'Erreur SQL : ' . $e->getMessage();
            $dbBadge  = 'badge-err';
        }
        break;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyMed — ENSA Tanger</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <a href="index.php" class="brand">
            <span class="brand-badge">+</span>
            <span>MyMed • ENSA Tanger</span>
        </a>
        <span class="badge <?= htmlspecialchars($dbBadge) ?>">
            BDD : <?= htmlspecialchars($dbStatus) ?>
        </span>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="card" style="margin-bottom:1.25rem; border-left:4px solid var(--primary);">
                <span class="badge badge-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <section class="hero">
            <div class="card">
                <span class="pill">Accès Réservé • @etu.uae.ac.ma</span>
                <h1>Plateforme médicale à la demande pour la communauté ENSA Tanger.</h1>
                <p class="lead">
                    Consultation au cabinet ou visite à domicile avec suivi GPS, dossier médical numérique et validation stricte des praticiens.
                </p>
                <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                    <a href="#praticiens" class="btn btn-primary">Découvrir les praticiens</a>
                    <a href="#connexion" class="btn btn-ghost">Connexion / Inscription</a>
                </div>
            </div>

            <div class="card" id="connexion">
                <h2 style="font-size:1.15rem; margin-bottom:0.4rem;">Connexion</h2>
                <p style="color:var(--text-muted); font-size:0.86rem; margin-bottom:1rem;">
                    Patient : <code>elbadriadam@etu.uae.ac.ma</code> • Médecin : <code>salma.bennani@etu.uae.ac.ma</code> • Admin : <code>admin@etu.uae.ac.ma</code> (mdp : <code>password</code>)
                </p>
                <form method="post" action="index.php?route=login">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                    <div class="field">
                        <label for="login_email">E-mail institutionnel (@etu.uae.ac.ma)</label>
                        <input id="login_email" name="email" type="email"
                               pattern="^[a-zA-Z0-9._-]+@etu\.uae\.ac\.ma$"
                               title="Utilisez votre adresse @etu.uae.ac.ma (ex: elbadriadam@etu.uae.ac.ma)"
                               placeholder="elbadriadam@etu.uae.ac.ma" required>
                    </div>
                    <div class="field">
                        <label for="login_password">Mot de passe</label>
                        <input id="login_password" name="password" type="password" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Se connecter</button>
                </form>
            </div>
        </section>

        <section class="card" style="margin-top:1.5rem;" id="inscription">
            <h2 style="font-size:1.15rem; margin-bottom:0.35rem;">Créer un compte institutionnel</h2>
            <p style="color:var(--text-muted); font-size:0.86rem; margin-bottom:1rem;">
                Seules les adresses se terminant par <code>@etu.uae.ac.ma</code> sont acceptées.
            </p>
            <form method="post" action="index.php?route=register" class="grid-3" style="margin-top:0;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                <div class="field">
                    <label for="reg_prenom">Prénom</label>
                    <input id="reg_prenom" name="prenom" type="text" placeholder="Adam" required>
                </div>
                <div class="field">
                    <label for="reg_nom">Nom</label>
                    <input id="reg_nom" name="nom" type="text" placeholder="Elbadri" required>
                </div>
                <div class="field">
                    <label for="reg_email">E-mail ENSA Tanger</label>
                    <input id="reg_email" name="email" type="email"
                           pattern="^[a-zA-Z0-9._-]+@etu\.uae\.ac\.ma$"
                           title="Exemple : elbadriadam@etu.uae.ac.ma"
                           placeholder="elbadriadam@etu.uae.ac.ma" required>
                </div>
                <div class="field">
                    <label for="reg_password">Mot de passe (min. 6 caractères)</label>
                    <input id="reg_password" name="password" type="password" minlength="6" required>
                </div>
                <div class="field">
                    <label for="reg_role">Profil</label>
                    <select id="reg_role" name="role" style="width:100%; padding:0.62rem 0.8rem; border:1px solid var(--border); border-radius:10px;">
                        <option value="patient">Patient (Étudiant)</option>
                        <option value="medecin">Médecin (Validation admin requise)</option>
                    </select>
                </div>
                <div class="field" style="display:flex; align-items:flex-end;">
                    <button type="submit" class="btn btn-ghost" style="width:100%;">S'inscrire</button>
                </div>
            </form>
        </section>

        <section id="praticiens" style="margin-top:2rem;">
            <h2 style="font-size:1.25rem; margin-bottom:0.85rem;">Praticiens disponibles</h2>
            <div class="grid-3">
                <?php foreach ($medecins as $m): ?>
                    <article class="card">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem;">
                            <span class="badge badge-info"><?= htmlspecialchars($m['specialite']) ?></span>
                            <?php if ((int)$m['est_valide'] === 1): ?>
                                <span class="badge badge-ok">Vérifié</span>
                            <?php else: ?>
                                <span class="badge badge-warn">En attente</span>
                            <?php endif; ?>
                        </div>
                        <h3 style="font-size:1.08rem; margin-bottom:0.25rem;">
                            <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?>
                        </h3>
                        <p style="color:var(--text-muted); font-size:0.88rem; margin-bottom:0.75rem;">
                            <?= htmlspecialchars($m['ville']) ?> •
                            <?= (int)$m['dispo_domicile'] === 1 ? 'Domicile disponible' : 'Cabinet uniquement' ?>
                        </p>
                        <p style="font-size:0.9rem; font-weight:600; color:var(--teal);">
                            Cabinet : <?= number_format((float)$m['tarif_cabinet'], 0) ?> DH •
                            Domicile : <?= number_format((float)$m['tarif_domicile'], 0) ?> DH
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</body>
</html>