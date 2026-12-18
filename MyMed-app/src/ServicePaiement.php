<?php

// Le "Système Paiement" du diagramme de cas d'utilisation.
// ATTENTION : c'est une simulation, aucun argent ne bouge.
// Si le projet va plus loin, remplacer payer() par l'API d'une vraie passerelle (CMI, Payzone...).

class ServicePaiement
{
    public static function payer(int $id_rdv, float $montant): array
    {
        if ($montant <= 0) {
            return ['ok' => false, 'message' => 'Montant invalide.'];
        }
        if (config('simuler_echec_paiement', false)) {
            return ['ok' => false, 'message' => 'Paiement refusé par la banque (simulation).'];
        }
        $reference = 'SIM-' . $id_rdv . '-' . strtoupper(bin2hex(random_bytes(3)));
        return ['ok' => true, 'reference' => $reference];
    }
}
