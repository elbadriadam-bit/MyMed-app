-- ============================================================================
-- BASE DE DONNÉES : MyMed (Application de Mise en Relation Médicale)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS mymed
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mymed;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS avis_litiges;
DROP TABLE IF EXISTS ordonnances;
DROP TABLE IF EXISTS paiements;
DROP TABLE IF EXISTS consultations;
DROP TABLE IF EXISTS creneaux_cabinet;
DROP TABLE IF EXISTS profils_medecins;
DROP TABLE IF EXISTS utilisateurs;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. TABLE UTILISATEURS (Patient, Médecin, Administrateur)
-- ----------------------------------------------------------------------------
CREATE TABLE utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe_hash VARCHAR(255) NOT NULL,
    telephone VARCHAR(25) DEFAULT NULL,
    role ENUM('patient', 'medecin', 'admin') NOT NULL DEFAULT 'patient',
    langues VARCHAR(150) DEFAULT 'Français, Arabe',
    statut_compte ENUM('actif', 'en_attente', 'suspendu') NOT NULL DEFAULT 'actif',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. TABLE PROFILS_MEDECINS (Extension métier pour les praticiens)
-- ----------------------------------------------------------------------------
CREATE TABLE profils_medecins (
    utilisateur_id INT UNSIGNED PRIMARY KEY,
    specialite VARCHAR(100) NOT NULL,
    num_ordre VARCHAR(60) NOT NULL UNIQUE,
    diplome_justificatif VARCHAR(255) DEFAULT NULL,
    est_valide TINYINT(1) NOT NULL DEFAULT 0, -- Validé par l'Admin
    dispo_domicile TINYINT(1) NOT NULL DEFAULT 1, -- Statut temps réel domicile
    adresse_cabinet VARCHAR(255) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    tarif_cabinet DECIMAL(8, 2) NOT NULL DEFAULT 250.00,
    tarif_domicile DECIMAL(8, 2) NOT NULL DEFAULT 400.00,
    note_moyenne DECIMAL(3, 2) NOT NULL DEFAULT 5.00,
    bio TEXT DEFAULT NULL,
    CONSTRAINT fk_medecin_user FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. TABLE CRENEAUX_CABINET (Disponibilités au cabinet médical)
-- ----------------------------------------------------------------------------
CREATE TABLE creneaux_cabinet (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medecin_id INT UNSIGNED NOT NULL,
    date_heure_debut DATETIME NOT NULL,
    date_heure_fin DATETIME NOT NULL,
    est_reserve TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_creneau_medecin FOREIGN KEY (medecin_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. TABLE CONSULTATIONS (Cabinet ou Domicile + Suivi GPS)
-- ----------------------------------------------------------------------------
CREATE TABLE consultations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    medecin_id INT UNSIGNED NOT NULL,
    creneau_id INT UNSIGNED DEFAULT NULL,
    mode ENUM('cabinet', 'domicile') NOT NULL,
    symptomes_motif TEXT NOT NULL,
    adresse_visite VARCHAR(255) DEFAULT NULL,
    lat_patient DECIMAL(10, 7) DEFAULT NULL,
    lng_patient DECIMAL(10, 7) DEFAULT NULL,
    statut ENUM('en_attente', 'acceptee', 'refusee', 'en_route', 'terminee', 'annulee')
        NOT NULL DEFAULT 'en_attente',
    montant DECIMAL(8, 2) NOT NULL,
    date_consultation DATETIME NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_consult_patient FOREIGN KEY (patient_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_medecin FOREIGN KEY (medecin_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    CONSTRAINT fk_consult_creneau FOREIGN KEY (creneau_id)
        REFERENCES creneaux_cabinet(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. TABLE PAIEMENTS (Relation <<include>> Réserver -> Payer)
-- ----------------------------------------------------------------------------
CREATE TABLE paiements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL UNIQUE,
    reference_transaction VARCHAR(100) NOT NULL UNIQUE,
    methode ENUM('carte_bancaire', 'especes_domicile', 'portefeuille') NOT NULL DEFAULT 'carte_bancaire',
    montant DECIMAL(8, 2) NOT NULL,
    statut_paiement ENUM('paye', 'en_attente', 'rembourse', 'echec') NOT NULL DEFAULT 'paye',
    date_paiement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paiement_consult FOREIGN KEY (consultation_id)
        REFERENCES consultations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. TABLE ORDONNANCES (Outils post-consultation & Dossier médical)
-- ----------------------------------------------------------------------------
CREATE TABLE ordonnances (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL UNIQUE,
    medecin_id INT UNSIGNED NOT NULL,
    contenu_prescription TEXT NOT NULL,
    notes_cliniques TEXT DEFAULT NULL,
    date_emission DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ordo_consult FOREIGN KEY (consultation_id)
        REFERENCES consultations(id) ON DELETE CASCADE,
    CONSTRAINT fk_ordo_medecin FOREIGN KEY (medecin_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. TABLE AVIS_LITIGES (Avis patients & Modération Back-Office Admin)
-- ----------------------------------------------------------------------------
CREATE TABLE avis_litiges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL,
    auteur_id INT UNSIGNED NOT NULL,
    note TINYINT UNSIGNED DEFAULT 5,
    commentaire TEXT NOT NULL,
    est_litige TINYINT(1) NOT NULL DEFAULT 0,
    statut_moderation ENUM('publie', 'en_cours', 'resolu', 'masque') NOT NULL DEFAULT 'publie',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_avis_consult FOREIGN KEY (consultation_id)
        REFERENCES consultations(id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_auteur FOREIGN KEY (auteur_id)
        REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- JEU DE DONNÉES DE DÉMONSTRATION
-- Mot de passe pour tous les comptes de test : "password"
-- ============================================================================
INSERT INTO utilisateurs (id, nom, prenom, email, mot_de_passe_hash, telephone, role, langues, statut_compte) VALUES
(1, 'Admin', 'MyMed', 'admin@mymed.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0600000001', 'admin', 'Français, Arabe, Anglais', 'actif'),
(2, 'Bennani', 'Dr. Salma', 'salma.bennani@mymed.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661112233', 'medecin', 'Français, Arabe', 'actif'),
(3, 'Tazi', 'Dr. Karim', 'karim.tazi@mymed.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661445566', 'medecin', 'Français, Arabe, Anglais', 'actif'),
(4, 'Alami', 'Dr. Nadia', 'nadia.alami@mymed.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0661778899', 'medecin', 'Français, Arabe', 'en_attente'),
(5, 'Elbadri', 'Adam', 'adam@mymed.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0670112233', 'patient', 'Français, Arabe, Anglais', 'actif');

INSERT INTO profils_medecins (utilisateur_id, specialite, num_ordre, est_valide, dispo_domicile, adresse_cabinet, ville, latitude, longitude, tarif_cabinet, tarif_domicile, note_moyenne, bio) VALUES
(2, 'Médecin Généraliste', 'OM-10452', 1, 1, '14 Boulevard Mohammed V', 'Tanger', 35.7673000, -5.7998000, 200.00, 350.00, 4.90, 'Médecin généraliste avec 8 ans d''expérience, consultations urgentes au cabinet et à domicile.'),
(3, 'Cardiologue', 'OM-20891', 1, 0, '88 Avenue des FAR', 'Rabat', 34.0209000, -6.8416000, 400.00, 600.00, 4.80, 'Spécialiste en cardiologie clinique, ECG et suivi cardiovasculaire.'),
(4, 'Pédiatre', 'OM-30912', 0, 1, '22 Rue Ibn Battouta', 'Casablanca', 33.5731000, -7.5898000, 300.00, 450.00, 5.00, 'Pédiatre spécialisée dans le suivi du nourrisson et les urgences pédiatriques.');

INSERT INTO creneaux_cabinet (id, medecin_id, date_heure_debut, date_heure_fin, est_reserve) VALUES
(1, 2, '2026-12-05 09:00:00', '2026-12-05 09:30:00', 0),
(2, 2, '2026-12-05 10:00:00', '2026-12-05 10:30:00', 0),
(3, 3, '2026-12-05 11:00:00', '2026-12-05 11:30:00', 0);

INSERT INTO consultations (id, patient_id, medecin_id, mode, symptomes_motif, adresse_visite, lat_patient, lng_patient, statut, montant, date_consultation) VALUES
(1, 5, 2, 'domicile', 'Fièvre persistante (39°C) et maux de gorge depuis 24h', 'Quartier Administratif, Larache', 35.1932000, -6.1557000, 'terminee', 350.00, '2026-12-01 15:30:00');

INSERT INTO paiements (consultation_id, reference_transaction, methode, montant, statut_paiement) VALUES
(1, 'TXN-MYMED-2026-0001', 'carte_bancaire', 350.00, 'paye');

INSERT INTO ordonnances (consultation_id, medecin_id, contenu_prescription, notes_cliniques) VALUES
(1, 2, 'Paracétamol 1g : 1 comprimé toutes les 6 heures en cas de fièvre (max 3g/jour) pendant 4 jours.\nRepos et hydratation abondante.', 'Angine virale probable. Contrôle si persistance après 48h.');