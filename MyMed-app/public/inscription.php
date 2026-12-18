<?php
require __DIR__ . '/../src/bootstrap.php';

if (Auth::utilisateur()) {
    rediriger('index.php');
}

$type = ($_GET['type'] ?? 'patient') === 'medecin' ? 'medecin' : 'patient';
$erreurs = [];

if (est_post()) {
    csrf_verifier();
    if ($type === 'patient') {
        $res = Auth::inscrire_patient($_POST);
    } else {
        $res = Auth::inscrire_medecin($_POST, $_FILES['diplome'] ?? []);
    }

    if ($res['ok']) {
        if ($type === 'patient') {
            flash('succes', 'Compte créé, tu peux te connecter.');
        } else {
            flash('succes', "Inscription envoyée. Ton profil sera visible après vérification de ton diplôme par l'administration.");
        }
        rediriger('connexion.php');
    }
    $erreurs = $res['erreurs'];
}

// pour ré-afficher ce qui a été tapé en cas d'erreur
function ancien(string $champ): string
{
    return e($_POST[$champ] ?? '');
}

$specialites = $type === 'medecin' ? Medecin::lister_specialites() : [];

$titre = $type === 'patient' ? 'Inscription patient' : 'Inscription médecin';
require __DIR__ . '/../templates/header.php';
?>

<h1><?= e($titre) ?></h1>

<?php if ($erreurs): ?>
    <div class="flash erreur">
        Le formulaire contient des erreurs :
        <ul class="erreurs">
            <?php foreach ($erreurs as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" class="carte" enctype="multipart/form-data">
    <?= csrf_champ() ?>

    <div class="ligne">
        <div><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" value="<?= ancien('prenom') ?>" required></div>
        <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= ancien('nom') ?>" required></div>
    </div>
    <div class="ligne">
        <div><label for="email">Email</label><input type="email" id="email" name="email" value="<?= ancien('email') ?>" required></div>
        <div><label for="telephone">Téléphone</label><input type="tel" id="telephone" name="telephone" value="<?= ancien('telephone') ?>" placeholder="06 12 34 56 78"></div>
    </div>

    <?php if ($type === 'patient'): ?>
        <div class="ligne">
            <div><label for="naissance">Date de naissance</label><input type="date" id="naissance" name="date_naissance" value="<?= ancien('date_naissance') ?>"></div>
            <div><label for="filiere">Filière (optionnel)</label><input type="text" id="filiere" name="filiere" value="<?= ancien('filiere') ?>" placeholder="ex : GSR1"></div>
        </div>
        <div class="ligne">
            <div><label for="adresse">Adresse</label><input type="text" id="adresse" name="adresse" value="<?= ancien('adresse') ?>"></div>
            <div><label for="ville">Ville</label><input type="text" id="ville" name="ville" value="<?= $_POST ? ancien('ville') : 'Tanger' ?>"></div>
        </div>
    <?php else: ?>
        <div class="ligne">
            <div>
                <label for="specialite">Spécialité</label>
                <select id="specialite" name="specialite_id" required>
                    <option value="">Choisir...</option>
                    <?php foreach ($specialites as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($_POST['specialite_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="ordre">N° d'inscription à l'Ordre</label><input type="text" id="ordre" name="numero_ordre" value="<?= ancien('numero_ordre') ?>" required></div>
        </div>
        <div class="ligne">
            <div><label for="tarif">Tarif de la consultation (MAD)</label><input type="number" id="tarif" name="tarif" min="1" max="5000" step="10" value="<?= ancien('tarif') ?>" required></div>
            <div><label for="langues">Langues parlées</label><input type="text" id="langues" name="langues" value="<?= $_POST ? ancien('langues') : 'Français, Arabe' ?>"></div>
        </div>
        <div class="ligne">
            <div><label for="cab_adresse">Adresse du cabinet</label><input type="text" id="cab_adresse" name="cabinet_adresse" value="<?= ancien('cabinet_adresse') ?>" required></div>
            <div><label for="cab_ville">Ville</label><input type="text" id="cab_ville" name="cabinet_ville" value="<?= $_POST ? ancien('cabinet_ville') : 'Tanger' ?>"></div>
        </div>
        <div class="ligne">
            <div><label for="latitude">Latitude du cabinet (optionnel)</label><input type="text" id="latitude" name="latitude" value="<?= ancien('latitude') ?>" placeholder="35.7595"></div>
            <div><label for="longitude">Longitude (optionnel)</label><input type="text" id="longitude" name="longitude" value="<?= ancien('longitude') ?>" placeholder="-5.8340"></div>
        </div>
        <label class="case"><input type="checkbox" name="visite_domicile" value="1" <?= !empty($_POST['visite_domicile']) ? 'checked' : '' ?>> Je propose des visites à domicile</label>

        <label for="diplome">Diplôme (PDF, JPG ou PNG, 2 Mo max)</label>
        <input type="file" id="diplome" name="diplome" accept=".pdf,.jpg,.jpeg,.png" required>
        <p class="discret">Ton profil sera visible des patients après vérification du diplôme et du numéro d'Ordre.</p>
    <?php endif; ?>

    <div class="ligne">
        <div><label for="mdp">Mot de passe (8 caractères min.)</label><input type="password" id="mdp" name="mot_de_passe" required></div>
        <div><label for="mdp2">Confirmer le mot de passe</label><input type="password" id="mdp2" name="mot_de_passe2" required></div>
    </div>

    <div class="actions">
        <button type="submit" class="btn">Créer le compte</button>
        <a class="btn sec" href="<?= url('connexion.php') ?>">J'ai déjà un compte</a>
    </div>
</form>

<?php require __DIR__ . '/../templates/footer.php'; ?>
