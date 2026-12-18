-- MyMed : structure de la base de données
-- Testé sur MariaDB 10.x (XAMPP) et MySQL 8
-- Ordre d'import : schema.sql puis seed.sql

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS mymed
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE mymed;

-- ------------------------------------------------------------
-- Comptes
-- ------------------------------------------------------------

CREATE TABLE utilisateurs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role            ENUM('patient','medecin','admin') NOT NULL,
    nom             VARCHAR(60)  NOT NULL,
    prenom          VARCHAR(60)  NOT NULL,
    email           VARCHAR(120) NOT NULL UNIQUE,
    mot_de_passe    VARCHAR(255) NOT NULL,
    telephone       VARCHAR(20)  NULL,
    actif           TINYINT(1)   NOT NULL DEFAULT 1,
    date_creation   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE patients (
    utilisateur_id  INT UNSIGNED PRIMARY KEY,
    date_naissance  DATE         NULL,
    adresse         VARCHAR(200) NULL,
    ville           VARCHAR(60)  NOT NULL DEFAULT 'Tanger',
    filiere         VARCHAR(40)  NULL,   -- ex : GSR1, GINF2... (optionnel)
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE specialites (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom   VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- symptômes saisis par le patient -> spécialités suggérées
CREATE TABLE symptomes (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom   VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE symptome_specialite (
    symptome_id    INT UNSIGNED NOT NULL,
    specialite_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (symptome_id, specialite_id),
    FOREIGN KEY (symptome_id)   REFERENCES symptomes(id)   ON DELETE CASCADE,
    FOREIGN KEY (specialite_id) REFERENCES specialites(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE medecins (
    utilisateur_id      INT UNSIGNED PRIMARY KEY,
    specialite_id       INT UNSIGNED NOT NULL,
    numero_ordre        VARCHAR(30)  NOT NULL UNIQUE,
    diplome_fichier     VARCHAR(120) NULL,
    tarif               DECIMAL(8,2) NOT NULL,
    langues             VARCHAR(100) NOT NULL DEFAULT 'Français, Arabe',
    bio                 TEXT NULL,
    -- le médecin propose les visites à domicile (réglage permanent)
    visite_domicile     TINYINT(1) NOT NULL DEFAULT 0,
    -- statut "disponible pour visite à domicile" (on/off en temps réel)
    dispo_domicile      TINYINT(1) NOT NULL DEFAULT 0,
    statut_validation   ENUM('en_attente','valide','rejete') NOT NULL DEFAULT 'en_attente',
    motif_rejet         VARCHAR(200) NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (specialite_id)  REFERENCES specialites(id)
) ENGINE=InnoDB;

-- un cabinet par médecin (message 8/9 du diagramme de séquence : lireCabinet)
CREATE TABLE cabinets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medecin_id  INT UNSIGNED NOT NULL UNIQUE,
    adresse     VARCHAR(200) NOT NULL,
    ville       VARCHAR(60)  NOT NULL DEFAULT 'Tanger',
    latitude    DECIMAL(9,6) NULL,
    longitude   DECIMAL(9,6) NULL,
    FOREIGN KEY (medecin_id) REFERENCES medecins(utilisateur_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Planning et rendez-vous
-- ------------------------------------------------------------

-- libre -> bloque (demande en attente) -> reserve (médecin accepte)
CREATE TABLE creneaux (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medecin_id     INT UNSIGNED NOT NULL,
    mode           ENUM('cabinet','domicile') NOT NULL,
    date_creneau   DATE NOT NULL,
    heure_debut    TIME NOT NULL,
    heure_fin      TIME NOT NULL,
    statut         ENUM('libre','bloque','reserve') NOT NULL DEFAULT 'libre',
    -- un médecin ne peut pas avoir deux créneaux qui commencent en même temps
    UNIQUE KEY uq_creneau (medecin_id, date_creneau, heure_debut),
    KEY idx_recherche (medecin_id, mode, statut, date_creneau),
    FOREIGN KEY (medecin_id) REFERENCES medecins(utilisateur_id) ON DELETE CASCADE,
    CHECK (heure_fin > heure_debut)
) ENGINE=InnoDB;

-- états : voir le diagramme d'états-transitions
--   en_attente -> confirme -> termine (paiement en attente) -> paye
--   en_attente -> refuse | expire
--   annule : ajouté en plus (annulation par le patient)
CREATE TABLE rendez_vous (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id            INT UNSIGNED NOT NULL,
    medecin_id            INT UNSIGNED NOT NULL,
    creneau_id            INT UNSIGNED NOT NULL,
    mode                  ENUM('cabinet','domicile') NOT NULL,
    motif                 VARCHAR(255) NOT NULL,
    lieu                  VARCHAR(255) NOT NULL,
    latitude              DECIMAL(9,6) NULL,
    longitude             DECIMAL(9,6) NULL,
    statut                ENUM('en_attente','confirme','refuse','expire','annule','termine','paye')
                          NOT NULL DEFAULT 'en_attente',
    montant               DECIMAL(8,2) NOT NULL,
    mode_paiement         ENUM('en_ligne','sur_place') NULL,
    paiement_statut       ENUM('en_attente','paye') NOT NULL DEFAULT 'en_attente',
    notes_medecin         TEXT NULL,
    date_demande          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_decision         DATETIME NULL,
    KEY idx_patient (patient_id, statut),
    KEY idx_medecin (medecin_id, statut),
    KEY idx_creneau (creneau_id),
    FOREIGN KEY (patient_id) REFERENCES patients(utilisateur_id),
    FOREIGN KEY (medecin_id) REFERENCES medecins(utilisateur_id),
    FOREIGN KEY (creneau_id) REFERENCES creneaux(id)
) ENGINE=InnoDB;

CREATE TABLE paiements (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rdv_id          INT UNSIGNED NOT NULL,
    montant         DECIMAL(8,2) NOT NULL,
    methode         ENUM('en_ligne','sur_place') NOT NULL,
    reference       VARCHAR(40) NULL,
    statut          ENUM('reussi','echoue') NOT NULL,
    date_paiement   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rdv (rdv_id),
    FOREIGN KEY (rdv_id) REFERENCES rendez_vous(id)
) ENGINE=InnoDB;

CREATE TABLE ordonnances (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rdv_id         INT UNSIGNED NOT NULL UNIQUE,
    contenu        TEXT NOT NULL,
    date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rdv_id) REFERENCES rendez_vous(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- un avis = lié à un rendez-vous réellement effectué (donc "vérifié")
CREATE TABLE avis (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rdv_id        INT UNSIGNED NOT NULL UNIQUE,
    patient_id    INT UNSIGNED NOT NULL,
    medecin_id    INT UNSIGNED NOT NULL,
    note          TINYINT UNSIGNED NOT NULL,
    commentaire   VARCHAR(500) NULL,
    visible       TINYINT(1) NOT NULL DEFAULT 1,   -- l'admin peut masquer
    date_avis     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_medecin (medecin_id, visible),
    FOREIGN KEY (rdv_id)     REFERENCES rendez_vous(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES patients(utilisateur_id),
    FOREIGN KEY (medecin_id) REFERENCES medecins(utilisateur_id),
    CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- correspond aux signaux du diagramme de séquence :
-- NouvelleDemande, AccordMédecin, RésultatRDV
CREATE TABLE notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT UNSIGNED NOT NULL,
    type            VARCHAR(30)  NOT NULL,
    message         VARCHAR(255) NOT NULL,
    rdv_id          INT UNSIGNED NULL,
    lu              TINYINT(1) NOT NULL DEFAULT 0,
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_user (utilisateur_id, lu),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
