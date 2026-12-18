<?php
declare(strict_types=1);

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function currentUser(): ?array
{
    startSecureSession();
    return $_SESSION['user'] ?? null;
}

function requireRole(array $roles): void
{
    $user = currentUser();
    if ($user === null) {
        header('Location: /login.php');
        exit;
    }

    if (!in_array($user['role'] ?? '', $roles, true)) {
        http_response_code(403);
        echo 'Accès refusé.';
        exit;
    }
}
