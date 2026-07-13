<?php
/**
 * Seed script - generates fresh BCrypt hashes and inserts seed users.
 * Run from CLI:  php sql/seed.php
 *
 * Use this if the hashes in schema.sql don't work on your PHP version.
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$db = Database::getInstance();

$users = [
    ['Administrator', 'admin@expense.com',    'Admin@123',    'admin'],
    ['Operator One',  'operator@expense.com', 'Operator@123', 'operator'],
];

foreach ($users as [$name, $email, $pwd, $role]) {
    $existing = $db->fetch('SELECT id FROM users WHERE email = ?', [$email]);
    $hash = password_hash($pwd, PASSWORD_BCRYPT);

    if ($existing) {
        $db->execute('UPDATE users SET password = ?, name = ?, role = ? WHERE email = ?',
            [$hash, $name, $role, $email]);
        echo "Updated: $email ($role)\n";
    } else {
        $db->insert('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)',
            [$name, $email, $hash, $role]);
        echo "Inserted: $email ($role)\n";
    }
}

echo "\nDone. Seed accounts:\n";
echo "  Admin    -> admin@expense.com    / Admin@123\n";
echo "  Operator -> operator@expense.com / Operator@123\n";
