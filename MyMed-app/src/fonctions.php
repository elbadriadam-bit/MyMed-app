<?php
// Petites fonctions utilisées un peu partout dans les pages

function config(string $cle, $defaut = null)
{
    return $GLOBALS['config'][$cle] ?? $defaut;
}

// échappe tout ce qui vient de la base ou d'un formulaire avant de l'afficher
function e($texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

function url(string $chemin = ''): string
{
    return rtrim(config('base_url', ''), '/') . '/' . ltrim($chemin, '/');
}

function rediriger(string $chemin): never
{
    header('Location: ' . url($chemin));
    exit;
}

function est_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// ---------- messages flash ----------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_recuperer(): array
{
    $liste = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $liste;
}

// ---------- CSRF ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verifier(): void
{
    $envoye = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $envoye)) {
        http_response_code(403);
        exit('Requête refusée (jeton de sécurité invalide). Recharge la page et réessaie.');
    }
}

// ---------- affichage ----------

function prix($montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' MAD';
}

function date_fr(string $date): string
{
    $jours = ['dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam'];
    $t = strtotime($date);
    return $jours[(int) date('w', $t)] . ' ' . date('d/m/Y', $t);
}

// 4.3 -> ★★★★☆
function etoiles(float $note): string
{
    $n = (int) round($note);
    return str_repeat('★', $n) . str_repeat('☆', 5 - $n);
}

function heure(string $h): string
{
    return substr($h, 0, 5);
}

// [libellé, classe css] pour chaque statut de rendez-vous (voir diagramme d'états)
function statut_rdv(string $statut): array
{
    $liste = [
        'en_attente' => ['En attente du médecin', 'attente'],
        'confirme'   => ['Confirmé', 'ok'],
        'refuse'     => ['Refusé', 'ko'],
        'expire'     => ['Expiré', 'neutre'],
        'annule'     => ['Annulé', 'neutre'],
        'termine'    => ['Terminé (paiement en attente)', 'attente'],
        'paye'       => ['Payé', 'ok'],
    ];
    return $liste[$statut] ?? [$statut, 'neutre'];
}

// lien vers un itinéraire (ouvre Google Maps / l'appli GPS du téléphone)
function lien_itineraire($lat, $lng): ?string
{
    if ($lat === null || $lng === null || $lat === '' || $lng === '') {
        return null;
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($lat . ',' . $lng);
}

function json_reponse($donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

// pour les LIKE : on neutralise % et _ saisis par l'utilisateur
function like_securise(string $texte): string
{
    return '%' . str_replace(['%', '_'], ['\\%', '\\_'], trim($texte)) . '%';
}
