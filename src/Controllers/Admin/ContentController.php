<?php
// src/Controllers/Admin/ContentController.php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AdminMiddleware;
use App\Services\AuditLogger;
use App\Services\CMSService;

class ContentController extends BaseController
{
    private CMSService $cms;

    public function __construct()
    {
        parent::__construct();
        $this->cms = new CMSService();
    }

    // ── Pages ─────────────────────────────────────────────────

    public function index(array $params = []): void
    {
        (new AdminMiddleware())->handle('content.view');
        $filters = ['status' => $this->get('status',''), 'search' => $this->get('q','')];
        $pages   = $this->cms->listPages($filters, (int)$this->get('page',1));
        $this->view('admin.cms.index', compact('pages', 'filters'));
    }

    public function create(array $params = []): void
    {
        (new AdminMiddleware())->handle('content.edit');
        $this->view('admin.cms.edit', ['page' => null]);
    }

    public function store(array $params = []): void
    {
        (new AdminMiddleware())->handle('content.edit');
        $this->verifyCsrf();

        $id = $this->cms->savePage($_POST);
        AuditLogger::log('page.create', 'Page', $id);
        $this->flash('success', 'Page créée.');
        $this->redirect("/admin/content/pages/$id/edit");
    }

    public function edit(array $params): void
    {
        (new AdminMiddleware())->handle('content.edit');
        $page     = $this->cms->getPage($params['id']);
        $versions = $this->cms->getPageVersions((int)$params['id']);
        if (!$page) { $this->redirect('/admin/content/pages'); }
        $this->view('admin.cms.edit', compact('page', 'versions'));
    }

    public function update(array $params): void
    {
        (new AdminMiddleware())->handle('content.edit');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->cms->savePage($_POST, $id);
        AuditLogger::log('page.update', 'Page', $id);

        if ($this->isAjax()) { $this->jsonSuccess(null, 'Page enregistrée.'); }
        $this->flash('success', 'Page mise à jour.');
        $this->redirect("/admin/content/pages/$id/edit");
    }

    public function delete(array $params): void
    {
        (new AdminMiddleware())->handle('content.delete');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->cms->deletePage($id);
        AuditLogger::log('page.delete', 'Page', $id);

        if ($this->isAjax()) { $this->jsonSuccess(null, 'Page supprimée.'); }
        $this->flash('success', 'Page supprimée.');
        $this->redirect('/admin/content/pages');
    }

    // ── Media ─────────────────────────────────────────────────

    public function media(array $params = []): void
    {
        (new AdminMiddleware())->handle('content.view');
        $media = $this->cms->listMedia((int)$this->get('page',1));
        $this->view('admin.cms.media', compact('media'));
    }

    public function uploadMedia(array $params = []): void
    {
        (new AdminMiddleware())->handle('content.edit');

        if (empty($_FILES['file'])) {
            $this->jsonError('Aucun fichier reçu.');
        }

        try {
            $adminId = \App\Core\Auth::admin()['id'] ?? 0;
            $result  = $this->cms->uploadMedia($_FILES['file'], $adminId);
            AuditLogger::log('media.upload', 'Media', (int)$result['id']);
            $this->jsonSuccess($result, 'Fichier uploadé.');
        } catch (\Exception $e) {
            $this->jsonError($e->getMessage());
        }
    }

    public function deleteMedia(array $params): void
    {
        (new AdminMiddleware())->handle('content.delete');
        $this->verifyCsrf();

        $id = (int)$params['id'];
        $this->cms->deleteMedia($id);
        AuditLogger::log('media.delete', 'Media', $id);
        $this->jsonSuccess(null, 'Fichier supprimé.');
    }
}
