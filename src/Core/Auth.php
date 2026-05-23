<?php
// src/Core/Auth.php

namespace App\Core;

class Auth
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Public login ──────────────────────────────────────────

    public function loginUser(string $email, string $password): array|false
    {
        $user = $this->db->fetch(
            "SELECT * FROM users WHERE email = ? AND status = 'active' LIMIT 1",
            [strtolower(trim($email))]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_role']  = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['last_active'] = time();

        return $user;
    }

    public static function user(): ?array
    {
        return isset($_SESSION['user_id']) ? [
            'id'    => $_SESSION['user_id'],
            'role'  => $_SESSION['user_role'],
            'email' => $_SESSION['user_email'],
            'name'  => $_SESSION['user_name'],
        ] : null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    // ── Admin login ───────────────────────────────────────────

    public function loginAdmin(string $email, string $password, string &$error = ''): array|false
    {
        $admin = $this->db->fetch(
            "SELECT a.*, r.permissions, r.name AS role_name 
             FROM admin_users a
             JOIN admin_roles r ON r.id = a.role_id
             WHERE a.email = ? AND a.is_active = 1 LIMIT 1",
            [strtolower(trim($email))]
        );

        if (!$admin) { $error = 'Identifiants invalides.'; return false; }

        // Locked?
        if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
            $error = 'Compte temporairement verrouillé. Réessayez plus tard.';
            return false;
        }

        if (!password_verify($password, $admin['password_hash'])) {
            $attempts = (int)$admin['login_attempts'] + 1;
            $lock = $attempts >= 5 ? ['locked_until' => date('Y-m-d H:i:s', time() + 900)] : [];
            $this->db->update('admin_users',
                array_merge(['login_attempts' => $attempts], $lock),
                'id = ?', [$admin['id']]
            );
            $error = 'Identifiants invalides.';
            return false;
        }

        // Reset attempts
        $this->db->update('admin_users', [
            'login_attempts' => 0,
            'locked_until'   => null,
            'last_login_at'  => date('Y-m-d H:i:s'),
            'last_login_ip'  => $_SERVER['REMOTE_ADDR'] ?? null,
        ], 'id = ?', [$admin['id']]);

        $_SESSION['admin_id']          = $admin['id'];
        $_SESSION['admin_email']       = $admin['email'];
        $_SESSION['admin_name']        = $admin['full_name'];
        $_SESSION['admin_role']        = $admin['role_name'];
        $_SESSION['admin_permissions'] = $admin['permissions'];
        $_SESSION['admin_last_active'] = time();

        return $admin;
    }

    public static function admin(): ?array
    {
        return isset($_SESSION['admin_id']) ? [
            'id'          => $_SESSION['admin_id'],
            'email'       => $_SESSION['admin_email'],
            'name'        => $_SESSION['admin_name'],
            'role'        => $_SESSION['admin_role'],
            'permissions' => json_decode($_SESSION['admin_permissions'] ?? '{}', true),
        ] : null;
    }

    public static function adminCheck(): bool
    {
        return isset($_SESSION['admin_id']);
    }

    public static function logout(): void
    {
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    // ── CSRF ─────────────────────────────────────────────────

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['_csrf'] ?? '', $token)) {
            http_response_code(419);
            die(json_encode(['error' => 'CSRF token invalide.']));
        }
    }

    // ── Passwords ─────────────────────────────────────────────

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
