<?php
// src/Controllers/Admin/UsersController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Core\Auth;
use App\Core\RBAC;
use App\Services\AuditLogger;

class UsersController extends BaseController
{
    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle('users.view');

        $filters = [
            'role'   => $this->get('role', ''),
            'status' => $this->get('status', ''),
            'search' => $this->get('q', ''),
        ];
        $page  = max(1, (int)$this->get('page', 1));
        $users = $this->listUsers($filters, $page);

        $this->view('admin.users.index', compact('users', 'filters', 'page'));
    }

    public function show(array $params): void
    {
        (new AdminMiddleware())->handle('users.view');

        $user = $this->findOrFail((int)$params['id']);

        $applications = $this->db->fetchAll(
            "SELECT a.*, o.title AS offer_title FROM applications a
             JOIN offers o ON o.id = a.offer_id
             WHERE a.candidate_id = ? ORDER BY a.applied_at DESC LIMIT 20",
            [$user['id']]
        );

        $quizSessions = $this->db->fetchAll(
            "SELECT s.*, q.title AS quiz_title FROM quiz_sessions s
             JOIN quizzes q ON q.id = s.quiz_id
             WHERE s.user_id = ? ORDER BY s.started_at DESC LIMIT 10",
            [$user['id']]
        );

        $logs = AuditLogger::fetch(['user_id' => $user['id']], 1, 15)['data'];

        $this->view('admin.users.show', compact('user', 'applications', 'quizSessions', 'logs'));
    }

    public function edit(array $params): void
    {
        (new AdminMiddleware())->handle('users.edit');
        $user = $this->findOrFail((int)$params['id']);
        $this->view('admin.users.edit', compact('user'));
    }

    public function update(array $params): void
    {
        (new AdminMiddleware())->handle('users.edit');
        $this->verifyCsrf();

        $id   = (int)$params['id'];
        $user = $this->findOrFail($id);

        $errors = $this->validate($_POST, [
            'first_name' => 'required|min:2|max:100',
            'last_name'  => 'required|min:2|max:100',
            'email'      => 'required|email',
            'role'       => 'required|in:candidate,recruiter',
            'status'     => 'required|in:active,suspended,pending',
        ]);

        if ($errors) {
            if ($this->isAjax()) { $this->jsonError('Données invalides.', 422, $errors); }
            $this->flash('error', 'Veuillez corriger les erreurs.');
            $this->redirect("/admin/users/$id/edit");
        }

        $newData = [
            'first_name' => htmlspecialchars($_POST['first_name'], ENT_QUOTES),
            'last_name'  => htmlspecialchars($_POST['last_name'], ENT_QUOTES),
            'email'      => strtolower(trim($_POST['email'])),
            'role'       => $_POST['role'],
            'status'     => $_POST['status'],
            'bio'        => htmlspecialchars($_POST['bio'] ?? '', ENT_QUOTES),
        ];

        $oldData = array_intersect_key($user, $newData);

        // Password change (optional)
        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 8) {
                $this->flash('error', 'Mot de passe trop court (min 8 caractères).');
                $this->redirect("/admin/users/$id/edit");
            }
            $newData['password_hash'] = Auth::hashPassword($_POST['new_password']);
        }

        $this->db->update('users', $newData, 'id = ?', [$id]);

        AuditLogger::log('user.update', 'User', $id, $oldData, $newData);

        if ($this->isAjax()) { $this->jsonSuccess(null, 'Utilisateur mis à jour.'); }
        $this->flash('success', 'Utilisateur mis à jour avec succès.');
        $this->redirect("/admin/users/$id");
    }

    public function suspend(array $params): void
    {
        (new AdminMiddleware())->handle('users.edit');
        $this->verifyCsrf();

        $id     = (int)$params['id'];
        $reason = htmlspecialchars($_POST['reason'] ?? '', ENT_QUOTES);

        $this->db->update('users', ['status' => 'suspended'], 'id = ?', [$id]);
        AuditLogger::log('user.suspend', 'User', $id, null, ['reason' => $reason]);

        $this->jsonSuccess(null, 'Compte suspendu.');
    }

    public function restore(array $params): void
    {
        (new AdminMiddleware())->handle('users.edit');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->db->update('users', ['status' => 'active'], 'id = ?', [$id]);
        AuditLogger::log('user.restore', 'User', $id);

        $this->jsonSuccess(null, 'Compte réactivé.');
    }

    public function delete(array $params): void
    {
        (new AdminMiddleware())->handle('users.delete');
        $this->verifyCsrf();

        $id   = (int)$params['id'];
        $user = $this->findOrFail($id);

        $this->db->delete('users', 'id = ?', [$id]);
        AuditLogger::log('user.delete', 'User', $id, $user);

        if ($this->isAjax()) { $this->jsonSuccess(null, 'Utilisateur supprimé.'); }
        $this->flash('success', 'Utilisateur supprimé.');
        $this->redirect('/admin/users');
    }

    public function bulkAction(array $params = []): void
    {
        (new AdminMiddleware())->handle('users.edit');
        $this->verifyCsrf();

        $action = $this->post('action', '');
        $ids    = array_map('intval', (array)($this->post('ids') ?? []));

        if (empty($ids)) { $this->jsonError('Aucun utilisateur sélectionné.'); }

        $allowed = ['suspend', 'activate', 'delete'];
        if (!in_array($action, $allowed, true)) { $this->jsonError('Action non autorisée.'); }

        if ($action === 'delete') RBAC::requirePermission('users.delete');

        foreach ($ids as $id) {
            match($action) {
                'suspend'  => $this->db->update('users', ['status' => 'suspended'], 'id = ?', [$id]),
                'activate' => $this->db->update('users', ['status' => 'active'], 'id = ?', [$id]),
                'delete'   => $this->db->delete('users', 'id = ?', [$id]),
            };
            AuditLogger::log("user.$action", 'User', $id);
        }

        $this->jsonSuccess(null, count($ids) . " utilisateur(s) traité(s).");
    }

    public function exportCsv(array $params = []): void
    {
        (new AdminMiddleware())->handle('users.view');

        $users = $this->db->fetchAll(
            "SELECT id, first_name, last_name, email, role, status, created_at FROM users ORDER BY id DESC"
        );

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Prénom', 'Nom', 'Email', 'Rôle', 'Statut', 'Date inscription']);
        foreach ($users as $u) {
            fputcsv($out, [$u['id'], $u['first_name'], $u['last_name'], $u['email'], $u['role'], $u['status'], $u['created_at']]);
        }
        fclose($out);
        exit;
    }

    // ── Private ───────────────────────────────────────────────

    private function findOrFail(int $id): array
    {
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$id]);
        if (!$user) {
            http_response_code(404);
            $this->view('admin.errors.404');
            exit;
        }
        return $user;
    }

    private function listUsers(array $filters, int $page): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['role'])) {
            $where[] = 'role = ?'; $params[] = $filters['role'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?'; $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
            $s = '%' . $filters['search'] . '%';
            $params = [...$params, $s, $s, $s];
        }

        return $this->db->paginate(
            "SELECT * FROM users WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC",
            $params, $page, 25
        );
    }
}
