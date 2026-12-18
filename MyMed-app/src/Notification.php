<?php

// Les "signaux" du diagramme de séquence (NouvelleDemande, AccordMédecin, RésultatRDV)
// sont stockés ici et affichés dans la page notifications.

class Notification
{
    public static function creer(int $id_utilisateur, string $type, string $message, ?int $id_rdv = null): void
    {
        $st = Database::get()->prepare(
            'INSERT INTO notifications (utilisateur_id, type, message, rdv_id, date_creation) VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([$id_utilisateur, $type, $message, $id_rdv, date('Y-m-d H:i:s')]);
    }

    public static function compter_non_lues(int $id_utilisateur): int
    {
        $st = Database::get()->prepare('SELECT COUNT(*) FROM notifications WHERE utilisateur_id = ? AND lu = 0');
        $st->execute([$id_utilisateur]);
        return (int) $st->fetchColumn();
    }

    public static function lister(int $id_utilisateur, int $limite = 50): array
    {
        $st = Database::get()->prepare(
            'SELECT * FROM notifications WHERE utilisateur_id = ? ORDER BY date_creation DESC, id DESC LIMIT ' . (int) $limite
        );
        $st->execute([$id_utilisateur]);
        return $st->fetchAll();
    }

    public static function tout_marquer_lu(int $id_utilisateur): void
    {
        $st = Database::get()->prepare('UPDATE notifications SET lu = 1 WHERE utilisateur_id = ?');
        $st->execute([$id_utilisateur]);
    }
}
