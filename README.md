# 🩺 MyMed — Plateforme Médicale à la Demande (ENSA Tanger)

> Mise en relation médicale rapide — **au cabinet** ou **en visite à domicile** — réservée aux adresses institutionnelles `@etu.uae.ac.ma`.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/Architecture-MVC_Modulaire-0284C7?style=for-the-badge)
![Accès](https://img.shields.io/badge/Domaine-@etu.uae.ac.ma-0F766E?style=for-the-badge)

---

## ✨ Fonctionnalités implémentées

* **Authentification & Rôles (`AuthController`, `UserModel`, `src/Helpers/auth.php`)**
  * Validation stricte des e-mails institutionnels `@etu.uae.ac.ma` à la connexion et à l'inscription.
  * Hachage des mots de passe (`password_hash` / `password_verify`), protection CSRF, sessions sécurisées et redirection selon le rôle (`patient`, `medecin`, `admin`).
* **Espace Patient (`PatientController`, `PatientModel`, `views/patient/dashboard.php`)**
  * Recherche par symptômes/mots-clés/ville avec suggestion automatique de spécialité, filtrage par spécialité, mode (`cabinet` / `domicile`) et disponibilité à domicile.
  * Réservation de consultation couplée au paiement (`<<include>>`) dans une transaction PDO (`consultations` + `paiements`).
  * Consultation des statuts, suivi de visite à domicile (`<<extend>>`) et dossier médical numérique (ordonnances et notes cliniques).
* **Espace Médecin (`MedecinController`, `MedecinModel`, `views/medecin/dashboard.php`)**
  * Activation/désactivation en temps réel du statut *Disponible à domicile*.
  * Gestion des demandes (`acceptee`, `refusee`, `en_route`, `terminee`), lien d'itinéraire GPS pour les visites à domicile et rédaction/mise à jour d'ordonnances numériques.
* **Back-Office Administrateur (`AdminController`, `AdminModel`, `views/admin/dashboard.php`)**
  * Indicateurs clés (utilisateurs, médecins en attente, consultations, revenus payés, litiges ouverts).
  * Validation des profils médecins (`est_valide` + activation du compte), modération des avis/litiges et gestion des statuts utilisateurs (`actif` / `suspendu`).

---

## 🏗️ Architecture du Projet

| Dossier / Fichier | Rôle |
| :--- | :--- |
| `config/` | Connexion PDO (`database.php`) et modèle de configuration (`config.example.php`). |
| `database/` | Script SQL complet (`mymed.sql`) : 7 tables relationnelles + données de démonstration. |
| `docs/uml/` | Cahier de cadrage et diagrammes UML. |
| `public/` | Point d'entrée unique (`index.php`) et feuilles de style (`assets/css/style.css`). |
| `src/Controllers/` | `AuthController.php`, `PatientController.php`, `MedecinController.php`, `AdminController.php`. |
| `src/Models/` | `UserModel.php`, `PatientModel.php`, `MedecinModel.php`, `AdminModel.php`. |
| `src/Helpers/` | `auth.php` (sessions, CSRF, RBAC, validation `@etu.uae.ac.ma`, messages flash). |
| `views/` | Vues par rôle : `patient/dashboard.php`, `medecin/dashboard.php`, `admin/dashboard.php`. |

```text
mymed/
├── config/
│   ├── config.example.php
│   └── database.php
├── database/
│   └── mymed.sql
├── docs/
│   └── uml/
├── public/
│   ├── index.php
│   └── assets/
│       ├── css/style.css
│       ├── js/
│       └── img/
├── src/
│   ├── Controllers/
│   ├── Models/
│   └── Helpers/
├── views/
│   ├── layouts/
│   ├── auth/
│   ├── patient/
│   ├── medecin/
│   └── admin/
├── .gitignore
└── README.md
