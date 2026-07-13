<?php
require_once __DIR__ . '/Database.php';

class User
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetch(
            'SELECT id, name, email, role, created_at FROM users WHERE id = ?',
            [$id]
        );
    }

    public function findByEmail(string $email): ?array
    {
        return $this->db->fetch(
            'SELECT * FROM users WHERE email = ?',
            [$email]
        );
    }

    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC'
        );
    }

    public function create(string $name, string $email, string $password, string $role): int
    {
        return $this->db->insert(
            'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_BCRYPT), $role]
        );
    }

    public function delete(int $id): int
    {
        return $this->db->execute('DELETE FROM users WHERE id = ?', [$id]);
    }

    public function updatePassword(int $id, string $newPassword): int
    {
        return $this->db->execute(
            'UPDATE users SET password = ? WHERE id = ?',
            [password_hash($newPassword, PASSWORD_BCRYPT), $id]
        );
    }
}
