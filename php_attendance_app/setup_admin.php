<?php
/**
 * Run this file ONCE after creating the database to (re)seed the default
 * admin accounts with proper bcrypt hashes:
 *   admin       / admin123   (Admin role)
 *   supervisor  / super123   (Supervisor role)
 *
 * Open in browser:  http://localhost/php_attendance_app/setup_admin.php
 * Then DELETE this file for security.
 */
require_once __DIR__ . '/config/database.php';

$accounts = [
    ['admin',      'admin123', 'Admin'],
    ['supervisor', 'super123', 'Supervisor'],
];

echo "<pre>";
foreach ($accounts as [$u, $p, $r]) {
    $hash = password_hash($p, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare(
        "INSERT INTO admins (username, password_hash, role) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = VALUES(role)"
    );
    $stmt->execute([$u, $hash, $r]);
    echo "Seeded: $u / $p  ($r)\n";
}
echo "\nDONE. Delete this file (setup_admin.php) now.";
echo "</pre>";
