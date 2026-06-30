<?php
/**
 * Session-based authentication helpers
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function current_admin(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id'       => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'] ?? '',
        'role'     => $_SESSION['admin_role'] ?? '',
    ];
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (($_SESSION['admin_role'] ?? '') !== 'Admin') {
        http_response_code(403);
        die('Access denied. Admin role required.');
    }
}

function logout(): void {
    $_SESSION = [];
    session_destroy();
}
