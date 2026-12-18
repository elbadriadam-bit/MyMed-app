<?php

// Cycle de vie d'un rendez-vous (voir le diagramme d'états-transitions) :
//   en_attente -> confirme -> termine -> paye
//   en_attente -> refuse | expire         (le créneau est libéré)
//   en_attente / confirme -> annule       (le créneau est libéré)

class RendezVous
{
    // lit un rendez-vous en le verrouillant (à appeler dans une transaction)
    private static function verrouiller(PDO $pdo, int $id): ?array
    {
        $st = $pdo->prepare(
            'SELECT r.*, c.date_creneau, c.heure_debut, c.heure_fin
             FROM rendez_vous r JOIN creneaux c ON c.id = r.creneau_id
             WHERE r.id = ? FOR UPDATE'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    private static function quand(array $rdv): string
    {
        return date_fr($rdv['date_creneau']) . ' à ' . heure($rdv['heure_debut']);
    }

    // Messages 21 à 26 : validerDemande -> créerDemande -> créerEtBloquerSiLibre -> résultat
    // Le SELECT ... FOR UPDATE évite que deux patients prennent le même créneau en même temps.
    public static function creer_demande(
        int $id_patient, int $id_medecin, int $id_creneau,
        string $mode, string $motif, ?string $adresse, ?float $lat, ?float $lng
    ): array {
        $motif = trim($motif);
        if ($motif === '') {
            return ['ok' => false, 'raison' => 'motif', 'message' => 'Indique le motif de la consultation.'];
        }
        if (mb_strlen($motif) > 255) {
            $motif = mb_substr($motif, 0, 255);
        }

        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM creneaux WHERE id = ? FOR UPDATE');
            $st->execute([$id_creneau]);
            $cr = $st->fetch();

            $debut = $cr ? strtotime($cr['date_creneau'] . ' ' . $cr['heure_debut']) : 0;
            if (!$cr || (int) $cr['medecin_id'] !== $id_medecin || $cr['mode'] !== $mode
                || $cr['statut'] !== 'libre' || $debut <= time()) {
                $pdo->rollBack();
                // message 43 : "créneau indisponible"
                return ['ok' => false, 'raison' => 'indisponible', 'message' => "Ce créneau n'est plus disponible."];
            }

            $st = $pdo->prepare(
                "SELECT m.tarif, m.visite_domicile, m.dispo_domicile
                 FROM medecins m JOIN utilisateurs u ON u.id = m.utilisateur_id
                 WHERE m.utilisateur_id = ? AND m.statut_validation = 'valide' AND u.actif = 1"
            );
            $st->execute([$id_medecin]);
            $med = $st->fetch();
            if (!$med) {
                $pdo->rollBack();
                return ['ok' => false, 'raison' => 'medecin', 'message' => "Ce médecin n'est pas disponible."];
            }

            // lieu de la consultation
            if ($mode === 'cabinet') {
                $st = $pdo->prepare('SELECT adresse, ville, latitude, longitude FROM cabinets WHERE medecin_id = ?');
                $st->execute([$id_medecin]);
                $cab = $st->fetch();
                if (!$cab) {
                    $pdo->rollBack();
                    return ['ok' => false, 'raison' => 'medecin', 'message' => "Ce médecin n'a pas de cabinet renseigné."];
                }
                $lieu = $cab['adresse'] . ', ' . $cab['ville'];
                $lat = $cab['latitude'];
                $lng = $cab['longitude'];
            } else {
                if (!$med['visite_domicile'] || !$med['dispo_domicile']) {
                    $pdo->rollBack();
                    return ['ok' => false, 'raison' => 'medecin', 'message' => "Ce médecin ne fait pas de visite à domicile en ce moment."];
                }
                $lieu = trim((string) $adresse);
                if ($lieu === '') {
                    $pdo->rollBack();
                    return ['ok' => false, 'raison' => 'adresse', 'message' => 'Renseigne ton adresse pour la visite à domicile.'];
                }
            }

            $pdo->prepare("UPDATE creneaux SET statut = 'bloque' WHERE id = ?")->execute([$id_creneau]);

            $st = $pdo->prepare(
                'INSERT INTO rendez_vous (patient_id, medecin_id, creneau_id, mode, motif, lieu, latitude, longitude, montant, date_demande)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $st->execute([$id_patient, $id_medecin, $id_creneau, $mode, $motif, $lieu, $lat, $lng, $med['tarif'], date('Y-m-d H:i:s')]);
            $id_rdv = (int) $pdo->lastInsertId();

            // signal NouvelleDemande(idRDV, motif, date, heures, lieu) vers le médecin
            Notification::creer(
                $id_medecin, 'nouvelle_demande',
                'Nouvelle demande (' . ($mode === 'domicile' ? 'domicile' : 'cabinet') . ') le '
                    . date_fr($cr['date_creneau']) . ' ' . heure($cr['heure_debut']) . '-' . heure($cr['heure_fin'])
                    . ' : ' . $motif,
                $id_rdv
            );

            $pdo->commit();
            return ['ok' => true, 'id' => $id_rdv];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Messages 28 à 31 : soumettreDécision -> traiterDécision -> enregistrerDécisionEtAjusterCréneau
    public static function decider(int $id_rdv, int $id_medecin, string $decision): array
    {
        if (!in_array($decision, ['accepte', 'refuse'], true)) {
            return ['ok' => false, 'message' => 'Décision invalide.'];
        }
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $rdv = self::verrouiller($pdo, $id_rdv);
            if (!$rdv || (int) $rdv['medecin_id'] !== $id_medecin) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Demande introuvable.'];
            }
            if ($rdv['statut'] !== 'en_attente') {
                $pdo->rollBack();
                return ['ok' => false, 'message' => "Cette demande n'est plus en attente."];
            }

            $nom_med = 'Dr ' . self::nom_medecin($pdo, $id_medecin);

            if ($decision === 'accepte') {
                $pdo->prepare("UPDATE rendez_vous SET statut = 'confirme', date_decision = ? WHERE id = ?")
                    ->execute([date('Y-m-d H:i:s'), $id_rdv]);
                $pdo->prepare("UPDATE creneaux SET statut = 'reserve' WHERE id = ?")->execute([$rdv['creneau_id']]);
                // signal AccordMédecin(idRDV, montant)
                Notification::creer(
                    (int) $rdv['patient_id'], 'accord_medecin',
                    "$nom_med a accepté ta demande du " . self::quand($rdv) . '. Montant : ' . prix($rdv['montant'])
                        . '. Choisis ton mode de paiement.',
                    $id_rdv
                );
            } else {
                // refus : le créneau redevient libre
                $pdo->prepare("UPDATE rendez_vous SET statut = 'refuse', date_decision = ? WHERE id = ?")
                    ->execute([date('Y-m-d H:i:s'), $id_rdv]);
                $pdo->prepare("UPDATE creneaux SET statut = 'libre' WHERE id = ?")->execute([$rdv['creneau_id']]);
                Notification::creer(
                    (int) $rdv['patient_id'], 'resultat_rdv',
                    "$nom_med ne peut pas te recevoir le " . self::quand($rdv) . '. Tu peux choisir un autre créneau.',
                    $id_rdv
                );
            }
            $pdo->commit();
            return ['ok' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    private static function nom_medecin(PDO $pdo, int $id): string
    {
        $st = $pdo->prepare('SELECT nom FROM utilisateurs WHERE id = ?');
        $st->execute([$id]);
        return (string) $st->fetchColumn();
    }

    public static function annuler(int $id_rdv, int $id_patient): array
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $rdv = self::verrouiller($pdo, $id_rdv);
            if (!$rdv || (int) $rdv['patient_id'] !== $id_patient) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Rendez-vous introuvable.'];
            }
            if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => "Ce rendez-vous ne peut plus être annulé."];
            }
            if ($rdv['paiement_statut'] === 'paye') {
                // pas de remboursement géré pour l'instant
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Rendez-vous déjà payé : contacte le médecin pour une annulation.'];
            }

            $pdo->prepare("UPDATE rendez_vous SET statut = 'annule' WHERE id = ?")->execute([$id_rdv]);
            $pdo->prepare("UPDATE creneaux SET statut = 'libre' WHERE id = ?")->execute([$rdv['creneau_id']]);
            Notification::creer(
                (int) $rdv['medecin_id'], 'resultat_rdv',
                'Le patient a annulé le rendez-vous du ' . self::quand($rdv) . '.', $id_rdv
            );
            $pdo->commit();
            return ['ok' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Messages 34 à 40 : choisirPaiement -> payer -> résultatPaiement -> finaliserRDV
    public static function payer_en_ligne(int $id_rdv, int $id_patient): array
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $rdv = self::verrouiller($pdo, $id_rdv);
            if (!$rdv || (int) $rdv['patient_id'] !== $id_patient) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Rendez-vous introuvable.'];
            }
            if (!in_array($rdv['statut'], ['confirme', 'termine'], true) || $rdv['paiement_statut'] === 'paye') {
                $pdo->rollBack();
                return ['ok' => false, 'message' => "Ce rendez-vous n'est pas à payer."];
            }

            // appel au service externe (simulé)
            $res = ServicePaiement::payer($id_rdv, (float) $rdv['montant']);

            $st = $pdo->prepare(
                'INSERT INTO paiements (rdv_id, montant, methode, reference, statut, date_paiement) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $st->execute([
                $id_rdv, $rdv['montant'], 'en_ligne', $res['reference'] ?? null,
                $res['ok'] ? 'reussi' : 'echoue', date('Y-m-d H:i:s'),
            ]);

            if (!$res['ok']) {
                // on garde la trace de l'échec, le rendez-vous reste à payer
                $pdo->commit();
                return ['ok' => false, 'message' => $res['message']];
            }

            // si la consultation est déjà terminée, le paiement clôt le rendez-vous
            $nouveau_statut = $rdv['statut'] === 'termine' ? 'paye' : $rdv['statut'];
            $pdo->prepare("UPDATE rendez_vous SET mode_paiement = 'en_ligne', paiement_statut = 'paye', statut = ? WHERE id = ?")
                ->execute([$nouveau_statut, $id_rdv]);

            Notification::creer(
                (int) $rdv['medecin_id'], 'resultat_rdv',
                'Paiement en ligne reçu (' . prix($rdv['montant']) . ') pour le rendez-vous du ' . self::quand($rdv) . '.',
                $id_rdv
            );
            $pdo->commit();
            return ['ok' => true, 'reference' => $res['reference']];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // branche "paiement sur place" : différé, à régler lors de la consultation
    public static function choisir_paiement_sur_place(int $id_rdv, int $id_patient): array
    {
        $st = Database::get()->prepare(
            "UPDATE rendez_vous SET mode_paiement = 'sur_place'
             WHERE id = ? AND patient_id = ? AND statut = 'confirme' AND paiement_statut = 'en_attente'"
        );
        $st->execute([$id_rdv, $id_patient]);
        if ($st->rowCount() === 0) {
            return ['ok' => false, 'message' => "Impossible de choisir ce mode de paiement pour ce rendez-vous."];
        }
        return ['ok' => true];
    }

    // le médecin note la fin de la consultation (+ notes et ordonnance éventuelle)
    public static function terminer(int $id_rdv, int $id_medecin, string $notes, string $ordonnance): array
    {
        // TODO : vérifier que le créneau est bien commencé (pour la démo on laisse libre)
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $rdv = self::verrouiller($pdo, $id_rdv);
            if (!$rdv || (int) $rdv['medecin_id'] !== $id_medecin || $rdv['statut'] !== 'confirme') {
                $pdo->rollBack();
                return ['ok' => false, 'message' => "Ce rendez-vous ne peut pas être clôturé."];
            }

            // déjà payé en ligne -> directement "payé", sinon "terminé (paiement en attente)"
            $statut = $rdv['paiement_statut'] === 'paye' ? 'paye' : 'termine';
            $pdo->prepare('UPDATE rendez_vous SET statut = ?, notes_medecin = ? WHERE id = ?')
                ->execute([$statut, trim($notes) ?: null, $id_rdv]);

            $ordonnance = trim($ordonnance);
            if ($ordonnance !== '') {
                $pdo->prepare(
                    'INSERT INTO ordonnances (rdv_id, contenu, date_creation) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE contenu = VALUES(contenu)'
                )->execute([$id_rdv, $ordonnance, date('Y-m-d H:i:s')]);
            }

            $message = 'Consultation du ' . self::quand($rdv) . ' terminée.';
            if ($ordonnance !== '') {
                $message .= ' Une ordonnance est disponible dans « Mes rendez-vous ».';
            }
            if ($statut === 'termine') {
                $message .= ' Reste à régler : ' . prix($rdv['montant']) . '.';
            }
            Notification::creer((int) $rdv['patient_id'], 'resultat_rdv', $message, $id_rdv);

            $pdo->commit();
            return ['ok' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // le médecin encaisse le paiement sur place d'une consultation terminée
    public static function encaisser_sur_place(int $id_rdv, int $id_medecin): array
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $rdv = self::verrouiller($pdo, $id_rdv);
            if (!$rdv || (int) $rdv['medecin_id'] !== $id_medecin
                || $rdv['statut'] !== 'termine' || $rdv['paiement_statut'] === 'paye') {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Rien à encaisser pour ce rendez-vous.'];
            }
            $pdo->prepare(
                'INSERT INTO paiements (rdv_id, montant, methode, reference, statut, date_paiement) VALUES (?, ?, ?, NULL, ?, ?)'
            )->execute([$id_rdv, $rdv['montant'], 'sur_place', 'reussi', date('Y-m-d H:i:s')]);
            $pdo->prepare("UPDATE rendez_vous SET mode_paiement = 'sur_place', paiement_statut = 'paye', statut = 'paye' WHERE id = ?")
                ->execute([$id_rdv]);
            Notification::creer((int) $rdv['patient_id'], 'resultat_rdv', 'Paiement de ' . prix($rdv['montant']) . ' enregistré. Merci !', $id_rdv);
            $pdo->commit();
            return ['ok' => true];
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }
    }

    // Une demande sans réponse (délai dépassé, ou créneau déjà commencé) passe à "expire"
    // et le créneau est libéré. Appelé quand on ouvre les pages concernées, pas besoin de cron.
    public static function expirer_anciennes(): int
    {
        $pdo = Database::get();
        $limite = date('Y-m-d H:i:s', time() - (int) config('delai_expiration_heures', 24) * 3600);

        $st = $pdo->prepare(
            "SELECT r.id FROM rendez_vous r JOIN creneaux c ON c.id = r.creneau_id
             WHERE r.statut = 'en_attente'
               AND (r.date_demande < ? OR TIMESTAMP(c.date_creneau, c.heure_debut) < ?)"
        );
        $st->execute([$limite, date('Y-m-d H:i:s')]);
        $ids = $st->fetchAll(PDO::FETCH_COLUMN);

        $nb = 0;
        foreach ($ids as $id) {
            $pdo->beginTransaction();
            try {
                $rdv = self::verrouiller($pdo, (int) $id);
                if ($rdv && $rdv['statut'] === 'en_attente') {
                    $pdo->prepare("UPDATE rendez_vous SET statut = 'expire' WHERE id = ?")->execute([$id]);
                    $pdo->prepare("UPDATE creneaux SET statut = 'libre' WHERE id = ?")->execute([$rdv['creneau_id']]);
                    Notification::creer(
                        (int) $rdv['patient_id'], 'resultat_rdv',
                        'Ta demande du ' . self::quand($rdv) . " a expiré faute de réponse du médecin. Le créneau est libéré.",
                        (int) $id
                    );
                    $nb++;
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('MyMed - expiration rdv ' . $id . ' : ' . $ex->getMessage());
            }
        }
        return $nb;
    }

    // ---------- lectures ----------

    public static function lister_pour_patient(int $id_patient): array
    {
        $st = Database::get()->prepare(
            'SELECT r.*, c.date_creneau, c.heure_debut, c.heure_fin,
                    u.nom AS med_nom, u.prenom AS med_prenom, s.nom AS specialite,
                    o.contenu AS ordonnance, a.id AS avis_id
             FROM rendez_vous r
             JOIN creneaux c ON c.id = r.creneau_id
             JOIN utilisateurs u ON u.id = r.medecin_id
             JOIN medecins m ON m.utilisateur_id = r.medecin_id
             JOIN specialites s ON s.id = m.specialite_id
             LEFT JOIN ordonnances o ON o.rdv_id = r.id
             LEFT JOIN avis a ON a.rdv_id = r.id
             WHERE r.patient_id = ?
             ORDER BY c.date_creneau DESC, c.heure_debut DESC'
        );
        $st->execute([$id_patient]);
        return $st->fetchAll();
    }

    public static function lister_pour_medecin(int $id_medecin, array $statuts): array
    {
        if (!$statuts) {
            return [];
        }
        $marques = implode(',', array_fill(0, count($statuts), '?'));
        $st = Database::get()->prepare(
            "SELECT r.*, c.date_creneau, c.heure_debut, c.heure_fin,
                    u.nom AS patient_nom, u.prenom AS patient_prenom, u.telephone AS patient_tel
             FROM rendez_vous r
             JOIN creneaux c ON c.id = r.creneau_id
             JOIN utilisateurs u ON u.id = r.patient_id
             WHERE r.medecin_id = ? AND r.statut IN ($marques)
             ORDER BY c.date_creneau, c.heure_debut"
        );
        $st->execute(array_merge([$id_medecin], $statuts));
        return $st->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $st = Database::get()->prepare(
            'SELECT r.*, c.date_creneau, c.heure_debut, c.heure_fin,
                    u.nom AS med_nom, u.prenom AS med_prenom,
                    p.nom AS patient_nom, p.prenom AS patient_prenom
             FROM rendez_vous r
             JOIN creneaux c ON c.id = r.creneau_id
             JOIN utilisateurs u ON u.id = r.medecin_id
             JOIN utilisateurs p ON p.id = r.patient_id
             WHERE r.id = ?'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
}
