🩺 MyMedPlateforme de Mise en Relation Médicale à la DemandeTrouvez et réservez rapidement un médecin généraliste ou spécialiste disponible, au cabinet médical ou en visite à domicile.Fonctionnalités •
Modélisation UML •
Architecture •
Installation •
Comptes Démo📖 À propos du projetMyMed est une application web full-stack conçue pour fluidifier l'accès aux soins. Elle met en relation directe les patients avec des praticiens vérifiés, tout en intégrant un back-office d'administration pour garantir la conformité médicale et le suivi de l'activité.Deux modes de consultation pris en charge :🏥 Au cabinet médical : Consultation des créneaux disponibles et itinéraire vers le cabinet.🚑 À domicile : Géolocalisation du patient, sélection d'un médecin mobile disponible et suivi de l'arrivée en temps réel.✨ Fonctionnalités principales👤 Espace Patient🩺 Espace Médecin🛡️ Espace AdministrateurRecherche intelligente par spécialité ou saisie des symptômesGestion en temps réel du statut « Disponible à domicile » et des créneauxVérification stricte des diplômes et du numéro à l'Ordre des MédecinsFiltres avancés : distance, tarifs, disponibilité immédiate, langues et avisGestion des demandes : aperçu du motif/symptômes, acceptation ou refusModération & Support : gestion des utilisateurs, litiges et avis publiésRéservation & Paiement sécurisé avec suivi d'arrivée du praticienNavigation : calcul d'itinéraire vers le domicile du patientTableau de bord analytique : KPIs, consultations et volume financierDossier médical numérique : historique et ordonnances téléchargeablesOutils post-consultation : rédaction d'ordonnances et notes cliniquesContrôle de la plateforme et supervision globale des accès📐 Modélisation UMLL'application s'appuie sur une conception UML complète disponible dans le répertoire /docs/uml/ :Diagramme de cas d'utilisation (Use Case) : Modélise les interactions entre les acteurs (Patient, Médecin, Administrateur et Système Paiement & GPS).Relations métier clés :<<include>> Réserver une consultation → S'authentifier / Payer la consultation (obligatoire pour valider toute prise de rendez-vous).<<extend>> Suivre trajet GPS ← Réserver une consultation (activé uniquement lors d'une consultation à domicile).Diagramme de classes & Modèle Relationnel (MLD/MCD) : Structure normalisée des utilisateurs, profils médecins, créneaux, consultations, paiements et ordonnances.🗂️ Architecture du projetLe projet suit une architecture MVC légère et modulaire afin de séparer proprement la logique métier, l'accès aux données et l'interface utilisateur :mymed/
├── 📁 config/
│   ├── database.php              # Connexion PDO sécurisée à MySQL
│   └── config.example.php        # Modèle de configuration locale
├── 📁 database/
│   └── mymed.sql                 # Schéma SQL complet + jeu de données de test
├── 📁 docs/
│   └── uml/                      # Cahier de cadrage et diagrammes UML
├── 📁 public/                    # Racine web publique (DocumentRoot)
│   ├── index.php                 # Point d'entrée et routage principal
│   └── 📁 assets/
│       ├── css/                  # Design system médical (variables CSS, composants)
│       ├── js/                   # Filtres dynamiques, géolocalisation et suivi statut
│       └── img/                  # Icônes, illustrations et avatars
├── 📁 src/
│   ├── Controllers/              # AuthController, PatientController, MedecinController, AdminController
│   ├── Models/                   # Modèles PDO (User, Consultation, Ordonnance, Paiement...)
│   └── Helpers/                  # Sécurité (CSRF, Sessions, RBAC, Validation)
├── 📁 views/
│   ├── layouts/                  # Header, Sidebar, Footer réutilisables
│   ├── auth/                     # Connexion & Inscription
│   ├── patient/                  # Vues de l'espace Patient
│   ├── medecin/                  # Vues de l'espace Médecin
│   └── admin/                    # Vues du Back-Office Administrateur
├── .gitignore
└── README.md
🚀 Installation en local (XAMPP)cd C:\xampp\htdocs
git clone https://github.com/VOTRE-UTILISATEUR/mymed.git
cd mymed
Lancez XAMPP Control Panel.Cliquez sur Start pour Apache et MySQL.Ouvrez http://localhost/phpmyadmin.Créez une base de données nommée mymed (interclassement utf8mb4_unicode_ci).Importez le fichier database/mymed.sql.Dupliquez config/config.example.php en config/config.local.php et vérifiez les identifiants MySQL (par défaut sous XAMPP : root sans mot de passe).Ouvrez votre navigateur sur : http://localhost/mymed/public/.🔐 Comptes de démonstrationRôleAdresse EmailMot de passeStatut🛡️ Administrateuradmin@mymed.localAdmin123!Actif🩺 Médecindr.alami@mymed.localMedecin123!Profil vérifié👤 Patientpatient@mymed.localPatient123!Actif🔒 Sécurité & Bonnes PratiquesRequêtes préparées (PDO) : Prévention systématique contre les injections SQL.Hachage des mots de passe : Utilisation native de password_hash() et password_verify().Contrôle d'accès par rôle (RBAC) : Isolation stricte des espaces Patient, Médecin et Admin.Protection XSS & CSRF : Échappement des données affichées (htmlspecialchars) et vérification des jetons CSRF sur les formulaires.
