🩺 MyMed — Plateforme de Mise en Relation Médicale à la DemandeTrouvez et réservez rapidement un médecin généraliste ou spécialiste disponible — au cabinet médical ou en visite à domicile.🔗 Navigation RapideÀ propos • Fonctionnalités • Modélisation UML • Architecture • Installation • Comptes Démo📖 À propos du projetMyMed est une application web full-stack conçue pour moderniser et fluidifier l'accès aux soins. Elle met en relation directe les patients avec des praticiens vérifiés, tout en offrant un back-office d'administration complet pour garantir la conformité médicale et le suivi de l'activité.🚑 Deux modes de consultation intégrés :🏥 Au cabinet médical : Consultation des créneaux horaires disponibles en temps réel et calcul d'itinéraire vers le cabinet du praticien.🏠 Visite à domicile : Géolocalisation du patient, filtrage des médecins mobiles disponibles dans la zone et suivi de l'arrivée en temps réel.✨ Fonctionnalités par espace👤 Espace Patient🩺 Espace Médecin🛡️ Espace AdministrateurRecherche intelligente par spécialité ou saisie de symptômesStatut en temps réel (Disponible à domicile / Cabinet)Vérification stricte des diplômes et du N° à l'Ordre des MédecinsFiltres avancés (distance, tarifs, dispo immédiate, langues, avis)Gestion des demandes avec aperçu des symptômes (Accepter / Refuser)Modération & Support (gestion des utilisateurs, avis et litiges)Réservation & Paiement sécurisé avec suivi d'arrivée GPSNavigation et calcul d'itinéraire vers le domicile du patientTableau de bord analytique (KPIs, consultations, volume financier)Dossier médical numérique (historique et ordonnances PDF)Outils post-consultation (ordonnances numériques et notes)Supervision globale de la sécurité et des accès de la plateforme📐 Modélisation UMLLa conception du système repose sur une modélisation UML rigoureuse (disponible dans /docs/uml/) :Diagramme de Cas d'Utilisation (Use Case) : Définit les interactions entre les acteurs (Patient, Médecin, Administrateur et Système Paiement & GPS).Relations métier clés :<<include>> Réserver une consultation ➔ S'authentifier & Payer la consultation (obligatoire pour valider toute prise de rendez-vous).<<extend>> Suivre trajet GPS ➔ Réserver une consultation (activé uniquement lorsqu'une visite à domicile est choisie).Diagramme de Classes & MLD/MCD : Base de données relationnelle normalisée garantissant l'intégrité des données médicales et financières.🗂️ Architecture du projetLe code suit une architecture MVC modulaire séparant clairement la configuration, les données, la logique métier et les vues :mymed/
├── 📁 config/
│   ├── database.php              # Connexion PDO sécurisée à MySQL
│   └── config.example.php        # Modèle de configuration locale
├── 📁 database/
│   └── mymed.sql                 # Script SQL complet + jeu de données de test
├── 📁 docs/
│   └── uml/                      # Cahier de cadrage et diagrammes UML
├── 📁 public/                    # Racine web publique (DocumentRoot)
│   ├── index.php                 # Point d'entrée unique & routeur
│   └── 📁 assets/
│       ├── css/                  # Design system médical (variables, composants)
│       ├── js/                   # Filtres dynamiques, géolocalisation & GPS
│       └── img/                  # Icônes, illustrations et avatars
├── 📁 src/
│   ├── Controllers/              # Auth, Patient, Medecin, Admin Controllers
│   ├── Models/                   # Modèles PDO (User, Consultation, Ordonnance...)
│   └── Helpers/                  # Sécurité (CSRF, Sessions, RBAC, Validation)
├── 📁 views/
│   ├── layouts/                  # Header, Sidebar, Footer réutilisables
│   ├── auth/                     # Pages de connexion et d'inscription
│   ├── patient/                  # Vues de l'espace Patient
│   ├── medecin/                  # Vues de l'espace Médecin
│   └── admin/                    # Vues du Back-Office Administrateur
├── .gitignore
└── README.md
🚀 Installation en local (XAMPP)1. Cloner le dépôt dans htdocscd C:\xampp\htdocs
git clone https://github.com/VOTRE-UTILISATEUR/mymed.git
cd mymed
2. Démarrer l'environnement serveurOuvrez XAMPP Control Panel.Démarrez les modules Apache et MySQL.3. Importer la base de donnéesAccédez à http://localhost/phpmyadmin.Créez une nouvelle base de données nommée mymed (utf8mb4_unicode_ci).Importez le fichier database/mymed.sql.4. Lancer l'applicationCopiez config/config.example.php vers config/config.local.php et vérifiez les accès MySQL (root par défaut sous XAMPP).Ouvrez votre navigateur sur : http://localhost/mymed/public/🔐 Comptes de démonstrationRôleAdresse EmailMot de passeStatut du compte🛡️ Administrateuradmin@mymed.localAdmin123!Actif🩺 Médecindr.alami@mymed.localMedecin123!Profil vérifié👤 Patientpatient@mymed.localPatient123!Actif🔒 Sécurité & Bonnes PratiquesProtection SQL : Utilisation systématique de PDO et des requêtes préparées.Authentification robuste : Hachage sécurisé des mots de passe via password_hash() et password_verify().Contrôle d'accès (RBAC) : Isolation stricte des routes et fonctionnalités selon le rôle (Patient, Médecin, Admin).Protection XSS & CSRF : Échappement des sorties HTML (htmlspecialchars) et jetons CSRF sur tous les formulaires sensibles.
