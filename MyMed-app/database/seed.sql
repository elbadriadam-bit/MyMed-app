-- MyMed : données de départ + comptes de test
-- mot de passe de TOUS les comptes de test : mymed123

SET NAMES utf8mb4;
USE mymed;

-- ---------- spécialités ----------
INSERT INTO specialites (nom) VALUES
    ('Médecine générale'),
    ('Pédiatrie'),
    ('Cardiologie'),
    ('Dermatologie'),
    ('Dentisterie'),
    ('ORL'),
    ('Ophtalmologie'),
    ('Gynécologie'),
    ('Psychiatrie'),
    ('Orthopédie'),
    ('Neurologie');

-- ---------- symptômes ----------
INSERT INTO symptomes (nom) VALUES
    ('fièvre'), ('toux'), ('fatigue'), ('mal de gorge'), ('maux de tête'),
    ('douleur thoracique'), ('palpitations'), ('essoufflement'),
    ('douleur dentaire'), ('gencives qui saignent'),
    ('acné'), ('démangeaisons'), ('éruption cutanée'),
    ('vision floue'), ('yeux rouges'),
    ('douleur à l''oreille'), ('nez bouché'), ('vertiges'),
    ('mal de dos'), ('douleur articulaire'), ('entorse'),
    ('anxiété'), ('insomnie'), ('règles douloureuses'),
    ('maux de ventre'), ('diarrhée');

INSERT INTO symptome_specialite (symptome_id, specialite_id)
SELECT sy.id, sp.id
FROM symptomes sy, specialites sp
WHERE (sy.nom, sp.nom) IN (
    ('fièvre', 'Médecine générale'), ('fièvre', 'Pédiatrie'),
    ('toux', 'Médecine générale'), ('toux', 'Pédiatrie'),
    ('fatigue', 'Médecine générale'),
    ('mal de gorge', 'ORL'), ('mal de gorge', 'Médecine générale'),
    ('maux de tête', 'Médecine générale'), ('maux de tête', 'Neurologie'),
    ('douleur thoracique', 'Cardiologie'),
    ('palpitations', 'Cardiologie'),
    ('essoufflement', 'Cardiologie'), ('essoufflement', 'Médecine générale'),
    ('douleur dentaire', 'Dentisterie'),
    ('gencives qui saignent', 'Dentisterie'),
    ('acné', 'Dermatologie'),
    ('démangeaisons', 'Dermatologie'),
    ('éruption cutanée', 'Dermatologie'), ('éruption cutanée', 'Pédiatrie'),
    ('vision floue', 'Ophtalmologie'),
    ('yeux rouges', 'Ophtalmologie'),
    ('douleur à l''oreille', 'ORL'), ('douleur à l''oreille', 'Pédiatrie'),
    ('nez bouché', 'ORL'),
    ('vertiges', 'ORL'), ('vertiges', 'Neurologie'),
    ('mal de dos', 'Orthopédie'), ('mal de dos', 'Médecine générale'),
    ('douleur articulaire', 'Orthopédie'),
    ('entorse', 'Orthopédie'),
    ('anxiété', 'Psychiatrie'),
    ('insomnie', 'Psychiatrie'), ('insomnie', 'Médecine générale'),
    ('règles douloureuses', 'Gynécologie'),
    ('maux de ventre', 'Médecine générale'), ('maux de ventre', 'Pédiatrie'),
    ('diarrhée', 'Médecine générale'), ('diarrhée', 'Pédiatrie')
);

-- ---------- comptes ----------
-- 1 = admin, 2-3 = patients, 4-9 = médecins
INSERT INTO utilisateurs (id, role, nom, prenom, email, mot_de_passe, telephone) VALUES
    (1, 'admin',   'Admin',      'MyMed',   'admin@mymed.test',      '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', NULL),
    (2, 'patient', 'Bennani',    'Salma',   'salma@mymed.test',      '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000001'),
    (3, 'patient', 'El Idrissi', 'Omar',    'omar@mymed.test',       '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000002'),
    (4, 'medecin', 'Ouazzani',   'Karima',  'k.ouazzani@mymed.test', '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000003'),
    (5, 'medecin', 'Tazi',       'Hamza',   'h.tazi@mymed.test',     '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000004'),
    (6, 'medecin', 'Cherkaoui',  'Nadia',   'n.cherkaoui@mymed.test','$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000005'),
    (7, 'medecin', 'Benjelloun', 'Reda',    'r.benjelloun@mymed.test','$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000006'),
    (8, 'medecin', 'Berrada',    'Anas',    'a.berrada@mymed.test',  '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000007'),
    -- celle-ci est en attente de validation (pour tester l'espace admin)
    (9, 'medecin', 'Lahlou',     'Imane',   'i.lahlou@mymed.test',   '$2y$10$4.uGtLLtB6W.DWvnTjfOWuE.CxMGad.CFk3pfDQZA2fo8h.moUECy', '0600000008');

INSERT INTO patients (utilisateur_id, date_naissance, adresse, ville, filiere) VALUES
    (2, '2004-03-14', 'Résidence Al Andalous, Av. de la Palestine', 'Tanger', 'GSR1'),
    (3, '2003-11-02', 'Quartier Marshan, rue 5', 'Tanger', 'GINF2');

INSERT INTO medecins
    (utilisateur_id, specialite_id, numero_ordre, tarif, langues, bio, visite_domicile, dispo_domicile, statut_validation)
VALUES
    (4, (SELECT id FROM specialites WHERE nom = 'Médecine générale'), 'ONM-TG-1001', 200.00, 'Français, Arabe, Espagnol',
        'Médecin généraliste, consultations au cabinet et visites à domicile.', 1, 1, 'valide'),
    (5, (SELECT id FROM specialites WHERE nom = 'Pédiatrie'), 'ONM-TG-1002', 250.00, 'Français, Arabe',
        'Pédiatre, suivi des nourrissons et des enfants.', 1, 0, 'valide'),
    (6, (SELECT id FROM specialites WHERE nom = 'Cardiologie'), 'ONM-TG-1003', 400.00, 'Français, Anglais',
        NULL, 0, 0, 'valide'),
    (7, (SELECT id FROM specialites WHERE nom = 'Dentisterie'), 'ONM-TG-1004', 250.00, 'Français, Arabe',
        NULL, 0, 0, 'valide'),
    (8, (SELECT id FROM specialites WHERE nom = 'Médecine générale'), 'ONM-TG-1005', 180.00, 'Français, Arabe, Anglais',
        'Généraliste, disponible en soirée.', 1, 1, 'valide'),
    (9, (SELECT id FROM specialites WHERE nom = 'Dermatologie'), 'ONM-TG-1006', 300.00, 'Français, Arabe',
        NULL, 0, 0, 'en_attente');

INSERT INTO cabinets (medecin_id, adresse, ville, latitude, longitude) VALUES
    (4, '12 Bd Pasteur',          'Tanger', 35.775800, -5.808300),
    (5, '8 Rue de Fès',           'Tanger', 35.769100, -5.812900),
    (6, '45 Av. Mohamed VI',      'Tanger', 35.786500, -5.801200),
    (7, '3 Rue Ibn Rochd',        'Tanger', 35.762300, -5.826400),
    (8, '27 Av. des FAR',         'Tanger', 35.771500, -5.799800),
    (9, '19 Rue Moulay Youssef',  'Tanger', 35.778200, -5.815500);

-- ---------- créneaux des 4 prochains jours ----------
-- cabinet : matin + début d'après-midi
INSERT INTO creneaux (medecin_id, mode, date_creneau, heure_debut, heure_fin)
SELECT m.utilisateur_id, 'cabinet', DATE_ADD(CURDATE(), INTERVAL j.n DAY), h.debut, ADDTIME(h.debut, '00:30:00')
FROM medecins m
CROSS JOIN (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4) j
CROSS JOIN (SELECT '09:00:00' AS debut UNION SELECT '09:30:00' UNION SELECT '10:00:00'
            UNION SELECT '10:30:00' UNION SELECT '11:00:00' UNION SELECT '15:00:00'
            UNION SELECT '15:30:00' UNION SELECT '16:00:00') h
WHERE m.statut_validation = 'valide';

-- domicile : en fin de journée, seulement pour ceux qui font des visites
INSERT INTO creneaux (medecin_id, mode, date_creneau, heure_debut, heure_fin)
SELECT m.utilisateur_id, 'domicile', DATE_ADD(CURDATE(), INTERVAL j.n DAY), h.debut, ADDTIME(h.debut, '01:00:00')
FROM medecins m
CROSS JOIN (SELECT 1 AS n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4) j
CROSS JOIN (SELECT '17:00:00' AS debut UNION SELECT '18:00:00' UNION SELECT '19:00:00') h
WHERE m.statut_validation = 'valide' AND m.visite_domicile = 1;

-- ---------- un ancien rendez-vous avec avis (pour avoir des notes affichées) ----------
INSERT INTO creneaux (id, medecin_id, mode, date_creneau, heure_debut, heure_fin, statut) VALUES
    (9001, 4, 'cabinet', DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:00:00', '10:30:00', 'reserve'),
    (9002, 6, 'cabinet', DATE_SUB(CURDATE(), INTERVAL 3 DAY), '15:00:00', '15:30:00', 'reserve');

INSERT INTO rendez_vous
    (id, patient_id, medecin_id, creneau_id, mode, motif, lieu, statut, montant, mode_paiement, paiement_statut, date_demande, date_decision)
VALUES
    (9001, 2, 4, 9001, 'cabinet', 'Fièvre depuis deux jours', '12 Bd Pasteur, Tanger', 'paye', 200.00, 'en_ligne', 'paye',
        DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),
    (9002, 3, 6, 9002, 'cabinet', 'Palpitations à l''effort', '45 Av. Mohamed VI, Tanger', 'paye', 400.00, 'sur_place', 'paye',
        DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO paiements (rdv_id, montant, methode, reference, statut) VALUES
    (9001, 200.00, 'en_ligne',  'SIM-9001-A1B2C3', 'reussi'),
    (9002, 400.00, 'sur_place', NULL,              'reussi');

INSERT INTO avis (rdv_id, patient_id, medecin_id, note, commentaire) VALUES
    (9001, 2, 4, 5, 'Très à l''écoute, rendez-vous à l''heure.'),
    (9002, 3, 6, 4, 'Bonne consultation, un peu d''attente.');
