<?php
// src/Controllers/Admin/DashboardController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Core\RBAC;
use App\Services\AuditLogger;

class DashboardController extends BaseController
{
    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle();

        $stats = $this->getKpis();
        $charts = $this->getChartData();
        $recentActivity = AuditLogger::fetch([], 1, 10)['data'];
        $systemAlerts = $this->getSystemAlerts();

        $this->view('admin.dashboard.index', compact(
            'stats', 'charts', 'recentActivity', 'systemAlerts'
        ));
    }

    public function apiStats(array $params = []): void
    {
        (new AdminMiddleware())->handle();
        $this->json($this->getKpis());
    }

    public function apiCharts(array $params = []): void
    {
        (new AdminMiddleware())->handle();
        $this->json($this->getChartData());
    }

    // ── Private helpers ───────────────────────────────────────

    private function getKpis(): array
    {
        return [
            'users_total'         => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM users"),
            'users_active'        => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE status='active'"),
            'users_new_7d'        => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"),
            'offers_total'        => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM offers"),
            'offers_published'    => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM offers WHERE status='published'"),
            'applications_total'  => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM applications"),
            'applications_7d'     => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM applications WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"),
            'quiz_sessions_total' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM quiz_sessions"),
            'quiz_completed'      => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM quiz_sessions WHERE status='completed'"),
            'quiz_avg_score'      => round((float) $this->db->fetchColumn("SELECT AVG(score) FROM quiz_sessions WHERE status='completed'"), 1),
            'pages_published'     => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM pages WHERE status='published'"),
        ];
    }

    private function getChartData(): array
    {
        // Last 30 days - registrations
        $registrations = $this->db->fetchAll(
            "SELECT DATE(created_at) AS day, COUNT(*) AS count
             FROM users
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY DATE(created_at) ORDER BY day ASC"
        );

        // Last 30 days - applications
        $applications = $this->db->fetchAll(
            "SELECT DATE(applied_at) AS day, COUNT(*) AS count
             FROM applications
             WHERE applied_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY DATE(applied_at) ORDER BY day ASC"
        );

        // Quiz scores distribution
        $scoreDistrib = $this->db->fetchAll(
            "SELECT
               CASE
                 WHEN score < 40 THEN '0-39'
                 WHEN score < 60 THEN '40-59'
                 WHEN score < 80 THEN '60-79'
                 ELSE '80-100'
               END AS range,
               COUNT(*) AS count
             FROM quiz_sessions WHERE status='completed' GROUP BY `range`"
        );

        // Applications by status
        $appStatus = $this->db->fetchAll(
            "SELECT status, COUNT(*) AS count FROM applications GROUP BY status"
        );

        return compact('registrations', 'applications', 'scoreDistrib', 'appStatus');
    }

    private function getSystemAlerts(): array
    {
        $alerts = [];

        $suspended = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM users WHERE status='suspended'");
        if ($suspended > 0) {
            $alerts[] = ['level' => 'warning', 'message' => "$suspended compte(s) utilisateur suspendu(s)"];
        }

        $maintenance = $this->db->fetchColumn("SELECT value FROM settings WHERE `key`='maintenance_mode'");
        if ($maintenance === '1') {
            $alerts[] = ['level' => 'danger', 'message' => 'Le mode maintenance est activé'];
        }

        $failedSmtp = $this->db->fetchColumn("SELECT value FROM settings WHERE `key`='smtp_pass'");
        if (empty($failedSmtp)) {
            $alerts[] = ['level' => 'info', 'message' => 'Configuration SMTP incomplète'];
        }

        return $alerts;
    }
}
