<?php
// src/Controllers/Admin/SettingsController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Services\AuditLogger;
use App\Services\CMSService;

class SettingsController extends BaseController
{
    private CMSService $cms;

    public function __construct()
    {
        parent::__construct();
        $this->cms = new CMSService();
    }

    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $group    = $this->get('group', 'general');
        $settings = $this->cms->getSettingsGroup($group);
        $this->view('admin.settings.index', compact('settings', 'group'));
    }

    public function update(array $params = []): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $this->verifyCsrf();

        $group   = $this->post('group', 'general');
        $current = $this->cms->getSettingsGroup($group);
        $updated = [];

        foreach ($current as $key => $setting) {
            $raw = $_POST[$key] ?? null;
            $value = match($setting['type']) {
                'boolean' => isset($_POST[$key]) ? '1' : '0',
                'integer' => (string)(int)($raw ?? 0),
                default   => htmlspecialchars($raw ?? '', ENT_QUOTES),
            };
            $updated[$key] = $value;
        }

        $this->cms->updateSettings($updated);

        AuditLogger::log('settings.update', 'Settings', null, null, ['group' => $group]);

        $this->flash('success', 'Paramètres enregistrés.');
        $this->redirect("/admin/settings?group=$group");
    }

    public function emailTemplates(array $params = []): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $templates = $this->db->fetchAll("SELECT * FROM email_templates ORDER BY name");
        $this->view('admin.settings.email-templates', compact('templates'));
    }

    public function editEmailTemplate(array $params): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $tpl = $this->db->fetch("SELECT * FROM email_templates WHERE id = ?", [(int)$params['id']]);
        if (!$tpl) { $this->redirect('/admin/settings?group=email'); }
        $this->view('admin.settings.email-template-edit', compact('tpl'));
    }

    public function updateEmailTemplate(array $params): void
    {
        (new AdminMiddleware())->handle('settings.manage');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->cms->updateEmailTemplate($id, [
            'subject'   => $_POST['subject'] ?? '',
            'body_html' => $_POST['body_html'] ?? '',
        ]);

        AuditLogger::log('email_template.update', 'EmailTemplate', $id);
        $this->flash('success', 'Template email mis à jour.');
        $this->redirect('/admin/settings/email-templates');
    }

    public function roles(array $params = []): void
    {
        (new AdminMiddleware())->handle('roles.manage');
        $roles = $this->db->fetchAll("SELECT * FROM admin_roles ORDER BY name");
        $allPerms = \App\Core\RBAC::allPermissions();
        $this->view('admin.settings.roles', compact('roles', 'allPerms'));
    }

    public function updateRole(array $params): void
    {
        (new AdminMiddleware())->handle('roles.manage');
        $this->verifyCsrf();

        $id   = (int)$params['id'];
        $role = $this->db->fetch("SELECT * FROM admin_roles WHERE id = ?", [$id]);
        if (!$role || $role['name'] === 'super_admin') {
            $this->jsonError('Rôle non modifiable.', 403);
        }

        $perms = \App\Core\RBAC::buildPermissionsFromPost($_POST);
        $old   = json_decode($role['permissions'], true);

        $this->db->update('admin_roles', ['permissions' => json_encode($perms)], 'id = ?', [$id]);
        AuditLogger::log('role.update', 'AdminRole', $id, $old, $perms);

        $this->jsonSuccess(null, 'Permissions mises à jour.');
    }
}
