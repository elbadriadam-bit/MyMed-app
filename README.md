# MyMed

Plateforme de consultations médicales à la demande pour les étudiants de l'ENSA Tanger : le patient cherche un médecin (par symptômes ou par spécialité), choisit une consultation au cabinet ou à domicile, le médecin accepte ou refuse, puis paiement en ligne ou sur place.

Ce dépôt contient la partie **PHP + SQL** (back-end et pages du site). Le design final et la version application Windows viendront après.

## Ce qu'il faut

- XAMPP avec PHP 8.1 ou plus (Apache + MySQL/MariaDB)
- l'extension `fileinfo` de PHP (activée par défaut dans XAMPP, elle sert à vérifier les diplômes envoyés)

## Installation (XAMPP)

1. Copier le dossier du projet dans `C:\xampp\htdocs\MyMed-app`
2. Lancer Apache et MySQL depuis le panneau XAMPP
3. Ouvrir phpMyAdmin (`http://localhost/phpmyadmin`), onglet **Importer**, et importer dans cet ordre :
   - `database/schema.sql` (crée la base `mymed` et les tables)
   - `database/seed.sql` (spécialités, symptômes, comptes de démo, créneaux)
4. Copier `config/config.example.php` en `config/config.php` et vérifier les valeurs (par défaut : utilisateur `root`, mot de passe vide, `base_url` = `/MyMed-app/public`)
5. Ouvrir `http://localhost/MyMed-app/public/`

Sans Apache, on peut aussi lancer le serveur intégré de PHP depuis la racine du projet :

```
php -S localhost:8000 -t public
```

et mettre `'base_url' => ''` dans `config/config.php`.

## Comptes de démo

Mot de passe pour tous : `mymed123`

| Rôle | Email |
|------|-------|
| Admin | admin@mymed.test |
| Patient | salma@mymed.test, omar@mymed.test |
| Médecin | k.ouazzani@mymed.test, h.tazi@mymed.test, n.cherkaoui@mymed.test, r.benjelloun@mymed.test, a.berrada@mymed.test |
| Médecin en attente de validation | i.lahlou@mymed.test |

Les médecins et les adresses de la démo sont inventés.

Le dernier compte sert à tester la validation par l'admin : tant qu'il n'est pas validé, il n'apparaît pas dans les recherches.

## Organisation du code

```
config/      configuration (config.php n'est pas versionné)
database/    schema.sql + seed.sql
src/         les classes PHP (la logique) : Auth, Medecin, Creneau, RendezVous, ...
templates/   en-tête et pied de page communs
public/      les pages (seul dossier vraiment accessible depuis le navigateur)
  patient/   recherche, fiche médecin, réservation, mes rendez-vous, paiement
  medecin/   demandes, créneaux, clôture de consultation
  admin/     statistiques, validation des médecins, utilisateurs, avis
  api/       deux petits points d'entrée JSON (médecins, créneaux)
storage/     diplômes envoyés par les médecins (hors de public/)
cron/        script optionnel pour faire expirer les demandes
```

Pas de framework : PHP simple, PDO pour la base, une classe par sujet dans `src/`. Les pages dans `public/` ne font presque que de l'affichage et appellent ces classes.

## Lien avec le diagramme de séquence

Les numéros sont ceux du diagramme « MyMed - Réservation et paiement ».

| Messages | Où dans le code |
|----------|-----------------|
| 2 à 6 : recherche de médecins | `Medecin::rechercher()`, page `public/patient/index.php` |
| 7 à 12 : choix du médecin et du mode, adresse / GPS | `public/patient/medecin.php`, `lien_itineraire()` |
| 13 : partage de la position | bouton dans `public/assets/js/app.js` |
| 14 à 20 : période et créneaux disponibles | `Creneau::chercher()` |
| 21 à 26 : validation de la demande, blocage du créneau | `RendezVous::creer_demande()` (transaction + `FOR UPDATE`) |
| 27 : signal NouvelleDemande | `Notification::creer()` dans `creer_demande()` |
| 28 à 32 : décision du médecin | `RendezVous::decider()` |
| 33 : signal AccordMédecin | `Notification::creer()` dans `decider()` |
| 34 à 40 : paiement en ligne ou sur place | `RendezVous::payer_en_ligne()`, `choisir_paiement_sur_place()`, `ServicePaiement` |
| 41 et 42 : signal RésultatRDV | notifications envoyées après le paiement / l'annulation |
| 43 : créneau indisponible | message d'erreur de `creer_demande()` |

## Statuts d'un rendez-vous

D'après le diagramme d'états :

```
en_attente -> confirme -> termine -> paye
     |-> refuse
     |-> expire   (pas de réponse du médecin après 24 h)
     |-> annule   (annulé par le patient)
```

Le diagramme d'états met « payé » après « terminé », alors que dans le diagramme de séquence le paiement en ligne se fait juste après l'accord du médecin. Pour que les deux marchent ensemble, on a deux colonnes : `statut` (étape du rendez-vous) et `paiement_statut` (payé ou pas). Un rendez-vous payé en ligne reste `confirme` jusqu'à la consultation, puis passe directement à `paye`. Un paiement sur place passe par `termine`, puis le médecin clique sur « Paiement reçu ».

Le créneau est `libre`, puis `bloque` dès qu'une demande est faite, puis `reserve` quand le médecin accepte. Il redevient `libre` si la demande est refusée, expire ou est annulée.

## API JSON

Pour la future appli Windows (connexion par la session, donc il faut d'abord se connecter comme patient) :

- `GET /api/medecins.php?symptomes=toux&mode=cabinet&tarif_max=300&tri=tarif`
- `GET /api/creneaux.php?medecin_id=4&mode=cabinet&date=2026-12-20&jours=3&h_min=09:00&h_max=18:00`

## Sécurité : ce qui est fait

- mots de passe avec `password_hash`, identifiant de session changé à la connexion
- jeton CSRF sur tous les formulaires POST
- toutes les valeurs affichées passent par `e()` (htmlspecialchars), aucune valeur venant de l'utilisateur n'est collée dans une requête SQL (requêtes préparées avec PDO)
- limitation des essais de connexion (5 échecs en 5 minutes, comptés par session : protection basique, un vrai bot la contournerait)
- diplômes : type vérifié avec `finfo` (pas seulement l'extension), 2 Mo max, nom de fichier aléatoire, rangés dans `storage/` et téléchargeables seulement par l'admin
- les dossiers autres que `public/` ont un `.htaccess` qui refuse l'accès direct
- les créneaux sont réservés dans une transaction avec `SELECT ... FOR UPDATE`, donc deux patients ne peuvent pas prendre le même

## Limites et à faire

- **Le paiement est simulé** (`src/ServicePaiement.php`). Il faudra une vraie passerelle (CMI, Payzone...) si le projet va plus loin. Pour tester un paiement refusé : `'simuler_echec_paiement' => true` dans `config.php`.
- Pas de remboursement : un rendez-vous déjà payé ne peut pas être annulé par le patient.
- Pas de gestion des litiges ni de suivi GPS en temps réel du médecin : on donne seulement un lien d'itinéraire Google Maps.
- Les notifications sont dans le site (pas d'email ni de SMS).
- `RendezVous::terminer()` ne vérifie pas que l'heure du rendez-vous est passée (laissé libre pour pouvoir faire la démo).
- `domaine_patient` dans `config.php` permet de limiter l'inscription aux emails de l'école. Il est vide pour l'instant : le vrai domaine reste à vérifier avec l'école.
- Le style (`public/assets/css/style.css`) est volontairement simple, la partie design est à reprendre.

## Version Windows (plus tard)

Pistes à discuter avec le groupe :

1. **Electron** : une fenêtre qui charge l'adresse du site (hébergé, ou en local avec le serveur PHP intégré)
2. **WebView2** dans une petite appli .NET, même principe
3. Si l'appli doit parler au site sans passer par les pages, utiliser l'API JSON de `public/api/` (à compléter, elle ne fait que la recherche pour l'instant)
