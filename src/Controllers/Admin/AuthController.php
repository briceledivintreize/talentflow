<?php
// src/Controllers/Admin/AuthController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\Auth;
use App\Services\AuditLogger;

class AuthController extends BaseController
{
    private array $rateLimitStore = []; // production: use Redis or DB

    public function loginForm(array $params = []): void
    {
        if (Auth::adminCheck()) { $this->redirect('/admin'); }
        $error   = $_GET['session_expired'] ?? false ? 'Session expirée. Reconnectez-vous.' : '';
        $this->view('admin.auth.login', compact('error'));
    }

    public function login(array $params = []): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('/admin/login'); }

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $ip       = AuditLogger::getIp();

        // Rate limit: 5 attempts / 15 min per IP
        if ($this->isRateLimited($ip)) {
            $this->view('admin.auth.login', ['error' => 'Trop de tentatives. Attendez 15 minutes.']);
            return;
        }

        $auth  = new Auth();
        $error = '';
        $admin = $auth->loginAdmin($email, $password, $error);

        if (!$admin) {
            AuditLogger::log('admin.login.failed', 'AdminUser', null, null, ['email' => $email, 'ip' => $ip]);
            $this->view('admin.auth.login', compact('error'));
            return;
        }

        AuditLogger::log('admin.login', 'AdminUser', (int)$admin['id']);
        $this->redirect('/admin');
    }

    public function logout(array $params = []): void
    {
        if (isset($_SESSION['admin_id'])) {
            AuditLogger::log('admin.logout', 'AdminUser', (int)$_SESSION['admin_id']);
        }
        Auth::logout();
        $this->redirect('/admin/login');
    }

    private function isRateLimited(string $ip): bool
    {
        // Simple file-based rate limit (use Redis in production)
        $key  = sys_get_temp_dir() . '/rl_' . md5($ip);
        $data = file_exists($key) ? json_decode(file_get_contents($key), true) : ['count'=>0,'reset'=>time()+900];

        if (time() > $data['reset']) { $data = ['count'=>0,'reset'=>time()+900]; }
        $data['count']++;
        file_put_contents($key, json_encode($data));

        return $data['count'] > 5;
    }
}
