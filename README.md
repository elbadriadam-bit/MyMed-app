# 🩺 MyMed — Plateforme de Mise en Relation Médicale à la Demande

> Trouvez et réservez rapidement un médecin généraliste ou spécialiste disponible — **au cabinet médical** ou **en visite à domicile**.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![UML](https://img.shields.io/badge/Modélisation-UML-0284C7?style=for-the-badge)
![Status](https://img.shields.io/badge/Statut-En_Développement-10B981?style=for-the-badge)

---

## 📖 À propos du projet

**MyMed** est une application web full-stack conçue pour moderniser et fluidifier l'accès aux soins. Elle met en relation directe les patients avec des praticiens vérifiés, tout en offrant un back-office d'administration complet pour garantir la conformité médicale et le suivi de l'activité.

* 🏥 **Consultation au cabinet médical** : Consultation des créneaux horaires disponibles en temps réel et itinéraire vers le cabinet du praticien.
* 🏠 **Visite à domicile** : Géolocalisation du patient, filtrage des médecins mobiles disponibles dans la zone et suivi de l'arrivée en temps réel.

---

## ✨ Fonctionnalités par Espace Utilisateur

| 👤 Espace Patient | 🩺 Espace Médecin | 🛡️ Espace Administrateur |
| :--- | :--- | :--- |
| Recherche intelligente par spécialité ou symptômes | Activation/désactivation du statut *Disponible à domicile* | Vérification stricte des diplômes et du N° à l'Ordre |
| Filtrage avancé (distance, tarifs, dispo, langues, avis) | Gestion des demandes (Accepter / Refuser) avec motif | Modération des avis et gestion des litiges |
| Réservation & paiement sécurisé avec suivi GPS | Navigation et calcul d'itinéraire vers le patient | Tableau de bord analytique (KPIs, consultations, revenus) |
| Dossier médical numérique (historique & ordonnances) | Rédaction d'ordonnances numériques et notes cliniques | Supervision globale des utilisateurs et de la sécurité |

---

## 📐 Modélisation UML

La conception du système repose sur une modélisation UML rigoureuse (disponible dans `/docs/uml/`) :

* **Diagramme de Cas d'Utilisation (Use Case)** : Définit les interactions entre les acteurs (*Patient*, *Médecin*, *Administrateur* et *Système Paiement & GPS*).
* **Relations métier clés** :
  * `<<include>>` **Réserver une consultation → S'authentifier & Payer** *(obligatoire pour valider toute prise de rendez-vous)*.
  * `<<extend>>` **Suivre trajet GPS → Réserver une consultation** *(activé uniquement lors d'une visite à domicile)*.
* **Diagramme de Classes & MLD/MCD** : Base de données relationnelle normalisée garantissant l'intégrité des données médicales et financières.

---

## 🏗️ Architecture du Projet (MVC Modulaire)

L'application suit une architecture **MVC (Modèle - Vue - Contrôleur)** claire et maintenable, séparant strictement la base de données, la logique métier et l'interface utilisateur.

### 1. Rôle des répertoires principaux

| Dossier | Couche | Responsabilité |
| :--- | :--- | :--- |
| `config/` | **Configuration** | Connexion sécurisée à MySQL via PDO et paramètres globaux. |
| `database/` | **Données (SQL)** | Script de création des tables, clés étrangères et données de test. |
| `docs/` | **Documentation** | Cahier de cadrage fonctionnel et diagrammes UML. |
| `public/` | **Point d'entrée** | Racine web publique (`index.php`), feuilles de style CSS, JS et images. |
| `src/` | **Logique Métier** | Contrôleurs (traitement des requêtes), Modèles (requêtes SQL) et Helpers. |
| `views/` | **Interface (UI)** | Templates HTML/PHP organisés par rôle (Patient, Médecin, Admin). |

### 2. Arborescence détaillée

```text
mymed/
│
├── config/
│   ├── database.php              # Connexion PDO sécurisée à MySQL
│   └── config.example.php        # Modèle de configuration locale
│
├── database/
│   └── mymed.sql                 # Schéma SQL complet + jeu de données de test
│
├── docs/
│   └── uml/                      # Cahier de cadrage et diagrammes UML
│
├── public/                       # Racine web accessible depuis le navigateur
│   ├── index.php                 # Point d'entrée unique (Front Controller / Routeur)
│   └── assets/
│       ├── css/                  # Design system médical (variables, composants)
│       ├── js/                   # Filtres dynamiques, géolocalisation & GPS
│       └── img/                  # Icônes, illustrations et avatars
│
├── src/
│   ├── Controllers/              # AuthController, PatientController, MedecinController, AdminController
│   ├── Models/                   # User, Medecin, Consultation, Paiement, Ordonnance, Avis
│   └── Helpers/                  # Sécurité (CSRF, Sessions, RBAC, Validation)
│
├── views/
│   ├── layouts/                  # Header, Sidebar et Footer réutilisables
│   ├── auth/                     # Pages de connexion et d'inscription
│   ├── patient/                  # Recherche, réservation, suivi GPS, dossier médical
│   ├── medecin/                  # Planning, demandes, ordonnances numériques
│   └── admin/                    # Validation praticiens, litiges, statistiques
│
├── .gitignore                    # Fichiers exclus du dépôt Git
└── README.md                     # Documentation principale du projet
