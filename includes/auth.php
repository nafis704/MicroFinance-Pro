<?php
/**
 * MicroFinance Pro - Authentication, Session, CSRF & Security Helpers
 */

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatMoney($amount): string
{
    return 'BDT ' . number_format((float) $amount, 2);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return !empty($_SESSION['csrf_token']) && is_string($submitted) && hash_equals($_SESSION['csrf_token'], $submitted);
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

function currentUser(): array
{
    return [
        'id'          => $_SESSION['user_id'] ?? null,
        'full_name'   => $_SESSION['full_name'] ?? 'Guest',
        'username'    => $_SESSION['username'] ?? '',
        'role'        => $_SESSION['role'] ?? '',
        'branch_name' => $_SESSION['branch_name'] ?? 'Dhaka Central Branch',
    ];
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireRole(string $role): void
{
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        $redirect = $_SESSION['role'] === 'branch_manager'
            ? BASE_URL . '/admin/dashboard.php'
            : BASE_URL . '/officer/dashboard.php';
        header('Location: ' . $redirect . '?error=unauthorized');
        exit;
    }
}

function redirectByRole(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    if ($_SESSION['role'] === 'branch_manager') {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . '/officer/dashboard.php');
    }
    exit;
}
