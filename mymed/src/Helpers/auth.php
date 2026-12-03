<?php

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    startSecureSession();
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function setFlash(string $type, string $message): void
{
    startSecureSession();
    $_SESSION['flash'] = [
        'type'    => $type, // 'ok' | 'err' | 'warn' | 'info'
        'message' => $message,
    ];
}

function pullFlash(): ?array
{
    startSecureSession();
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function currentUser(): ?array
{
    startSecureSession();
    return $_SESSION['user'] ?? null;
}

function redirectByRole(string $role): void
{
    $target = match ($role) {
        'admin'   => 'index.php?route=admin_dashboard',
        'medecin' => 'index.php?route=medecin_dashboard',
        default   => 'index.php?route=patient_dashboard',
    };
    header('Location: ' . $target);
    exit;
}
function isValidInstitutionalEmail(string $email): bool
{
    $email = trim(mb_strtolower($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Autorise uniquement les adresses institutionnelles UAE / ENSA Tanger (@etu.uae.ac.ma)
    return (bool) preg_match('/^[a-z0-9._-]+@etu\.uae\.ac\.ma$/i', $email);
}