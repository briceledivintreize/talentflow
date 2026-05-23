<?php
// src/Controllers/Admin/AuditController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Services\AuditLogger;
use App\Services\CMSService;

class AuditController extends BaseController
{
    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle('audit.view');

        $filters = [
            'action'    => $this->get('action', ''),
            'user_id'   => $this->get('user_id', ''),
            'entity'    => $this->get('entity', ''),
            'date_from' => $this->get('date_from', date('Y-m-d', strtotime('-7 days'))),
            'date_to'   => $this->get('date_to', date('Y-m-d')),
        ];
        $page = (int)$this->get('page', 1);
        $logs = AuditLogger::fetch($filters, $page, 50);

        // Distinct entities for filter dropdown
        $entities = $this->db->fetchAll("SELECT DISTINCT entity FROM audit_logs WHERE entity IS NOT NULL ORDER BY entity");

        $this->view('admin.audit.index', compact('logs', 'filters', 'entities'));
    }

    public function exportCsv(array $params = []): void
    {
        (new AdminMiddleware())->handle('audit.view');

        $filters = [
            'date_from' => $this->get('date_from', date('Y-m-d', strtotime('-30 days'))),
            'date_to'   => $this->get('date_to', date('Y-m-d')),
        ];

        $rows = AuditLogger::fetch($filters, 1, 10000)['data'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Admin', 'Action', 'Entité', 'Entité ID', 'IP', 'Date']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['id'], $r['admin_name'] ?? 'Système', $r['action'], $r['entity'], $r['entity_id'], $r['ip'], $r['created_at']]);
        }
        fclose($out);
        exit;
    }

    public function purge(array $params = []): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $this->verifyCsrf();

        $days    = (int)$this->post('days', 90);
        $deleted = AuditLogger::purge($days);

        AuditLogger::log('audit.purge', 'AuditLog', null, null, ['days' => $days, 'deleted' => $deleted]);
        $this->jsonSuccess(['deleted' => $deleted], "$deleted entrée(s) supprimée(s).");
    }
}
