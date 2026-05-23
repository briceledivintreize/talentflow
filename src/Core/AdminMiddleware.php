<?php
// src/Core/AdminMiddleware.php

namespace App\Core;

class AdminMiddleware
{
    /**
     * Vérifie la session admin et le timeout d'inactivité.
     * Redirige vers /admin/login si non authentifié.
     */
    public function handle(?string $requiredPermission = null): void
    {
        // ── Auth check ─────────────────────────────────────────
        if (!isset($_SESSION['admin_id'])) {
            $this->redirectToLogin();
        }

        // ── Inactivity timeout (30 min) ────────────────────────
        $lifetime = (int)($_ENV['ADMIN_SESSION_LIFETIME'] ?? 1800);
        if (isset($_SESSION['admin_last_active'])) {
            if ((time() - $_SESSION['admin_last_active']) > $lifetime) {
                Auth::logout();
                $this->redirectToLogin('session_expired=1');
            }
        }
        $_SESSION['admin_last_active'] = time();

        // ── Permission check ───────────────────────────────────
        if ($requiredPermission !== null) {
            RBAC::requirePermission($requiredPermission);
        }
    }

    private function redirectToLogin(string $query = ''): never
    {
        $url = '/admin/login' . ($query ? "?$query" : '');
        header("Location: $url");
        exit;
    }
}
