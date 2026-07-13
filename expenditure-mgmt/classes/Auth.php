<?php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/JWT.php';

/**
 * Auth - handles login, logout, JWT and current user context.
 */
class Auth
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function login(string $email, string $password): array
    {
        $user = $this->db->fetch(
            'SELECT * FROM users WHERE email = ? LIMIT 1',
            [$email]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        $token = JWT::encode(
            [
                'sub'  => (int) $user['id'],
                'role' => $user['role'],
                'name' => $user['name'],
            ],
            JWT_SECRET,
            JWT_TTL
        );

        setcookie(JWT_COOKIE_NAME, $token, [
            'expires'  => time() + JWT_TTL,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // Also store minimal session data for CSRF / UI use
        $_SESSION['user_id']   = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];

        return ['success' => true, 'user' => $user];
    }

    public function logout(): void
    {
        setcookie(JWT_COOKIE_NAME, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    public function user(): ?array
    {
        $token = $_COOKIE[JWT_COOKIE_NAME] ?? null;
        if (!$token) return null;

        $payload = JWT::decode($token, JWT_SECRET);
        if (!$payload) return null;

        $user = $this->db->fetch('SELECT id, name, email, role, created_at FROM users WHERE id = ?', [$payload['sub']]);
        return $user ?: null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function requireLogin(): array
    {
        $user = $this->user();
        if (!$user) {
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
        return $user;
    }

    public function requireRole(string $role): array
    {
        $user = $this->requireLogin();
        if ($user['role'] !== $role) {
            http_response_code(403);
            die('Forbidden - insufficient permissions.');
        }
        return $user;
    }

    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}
