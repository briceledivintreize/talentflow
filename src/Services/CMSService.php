<?php
// src/Services/CMSService.php

namespace App\Services;

use App\Core\Database;
use App\Core\Auth;

class CMSService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Pages ─────────────────────────────────────────────────

    public function getPage(string $slugOrId): ?array
    {
        $col = is_numeric($slugOrId) ? 'id' : 'slug';
        return $this->db->fetch(
            "SELECT p.*, a.full_name AS author_name FROM pages p
             LEFT JOIN admin_users a ON a.id = p.author_id
             WHERE p.$col = ?",
            [$slugOrId]
        ) ?: null;
    }

    public function listPages(array $filters = [], int $page = 1): array
    {
        $where  = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[]  = 'p.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[]  = '(p.title LIKE ? OR p.slug LIKE ?)';
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT p.*, a.full_name AS author_name
                FROM pages p LEFT JOIN admin_users a ON a.id = p.author_id
                WHERE " . implode(' AND ', $where) . " ORDER BY p.updated_at DESC";

        return $this->db->paginate($sql, $params, $page, 20);
    }

    public function savePage(array $data, ?int $id = null): int
    {
        $adminId = Auth::admin()['id'] ?? null;

        // Sanitize WYSIWYG content
        $data['content'] = $this->purifyHtml($data['content'] ?? '');

        $fields = [
            'slug'       => $this->slugify($data['title']),
            'title'      => $data['title'],
            'content'    => $data['content'],
            'meta_title' => $data['meta_title'] ?? $data['title'],
            'meta_desc'  => substr($data['meta_desc'] ?? strip_tags($data['content']), 0, 320),
            'status'     => $data['status'] ?? 'draft',
            'author_id'  => $adminId,
        ];

        if ($id) {
            $current = $this->getPage((string)$id);
            if ($current) {
                // Version snapshot
                $this->db->insert('page_versions', [
                    'page_id'  => $id,
                    'version'  => (int)$current['version'],
                    'content'  => $current['content'],
                    'saved_by' => $adminId,
                ]);
                $fields['version'] = (int)$current['version'] + 1;
            }
            $this->db->update('pages', $fields, 'id = ?', [$id]);
            return $id;
        }

        return (int) $this->db->insert('pages', array_merge($fields, ['version' => 1]));
    }

    public function deletePage(int $id): void
    {
        $this->db->delete('pages', 'id = ?', [$id]);
    }

    public function getPageVersions(int $pageId): array
    {
        return $this->db->fetchAll(
            "SELECT pv.*, a.full_name AS saved_by_name
             FROM page_versions pv LEFT JOIN admin_users a ON a.id = pv.saved_by
             WHERE pv.page_id = ? ORDER BY pv.version DESC",
            [$pageId]
        );
    }

    // ── Settings ──────────────────────────────────────────────

    public function getSetting(string $key, mixed $default = null): mixed
    {
        $row = $this->db->fetch("SELECT value, type FROM settings WHERE `key` = ?", [$key]);
        if (!$row) return $default;

        return match($row['type']) {
            'boolean' => (bool)(int)$row['value'],
            'integer' => (int)$row['value'],
            'json'    => json_decode($row['value'], true),
            default   => $row['value'],
        };
    }

    public function getSettingsGroup(string $group): array
    {
        $rows = $this->db->fetchAll(
            "SELECT * FROM settings WHERE `group` = ? ORDER BY `key`", [$group]
        );
        $result = [];
        foreach ($rows as $row) $result[$row['key']] = $row;
        return $result;
    }

    public function updateSetting(string $key, mixed $value): void
    {
        $this->db->update('settings', [
            'value'      => is_bool($value) ? (int)$value : (is_array($value) ? json_encode($value) : $value),
            'updated_at' => date('Y-m-d H:i:s'),
        ], '`key` = ?', [$key]);
    }

    public function updateSettings(array $kvPairs): void
    {
        $this->db->transaction(function () use ($kvPairs) {
            foreach ($kvPairs as $key => $value) {
                $this->updateSetting($key, $value);
            }
        });
    }

    // ── Media ─────────────────────────────────────────────────

    public function uploadMedia(array $file, int $uploadedBy): array
    {
        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        $up  = $cfg['upload'];

        if ($file['size'] > $up['max_size']) {
            throw new \RuntimeException("Fichier trop volumineux (max 10 MB).");
        }
        if (!in_array($file['type'], $up['allowed_mime'], true)) {
            throw new \RuntimeException("Type de fichier non autorisé.");
        }

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = bin2hex(random_bytes(16)) . '.' . strtolower($ext);
        $dest     = rtrim($up['path'], '/') . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new \RuntimeException("Échec de l'upload.");
        }

        $id = $this->db->insert('media', [
            'filename'      => $filename,
            'original_name' => htmlspecialchars($file['name'], ENT_QUOTES),
            'path'          => '/uploads/' . $filename,
            'mime'          => $file['type'],
            'size'          => $file['size'],
            'uploaded_by'   => $uploadedBy,
        ]);

        return ['id' => $id, 'path' => '/uploads/' . $filename, 'name' => $filename];
    }

    public function listMedia(int $page = 1): array
    {
        return $this->db->paginate(
            "SELECT m.*, a.full_name AS uploader_name FROM media m
             LEFT JOIN admin_users a ON a.id = m.uploaded_by
             ORDER BY m.created_at DESC",
            [], $page, 30
        );
    }

    public function deleteMedia(int $id): void
    {
        $media = $this->db->fetch("SELECT * FROM media WHERE id = ?", [$id]);
        if ($media) {
            $path = dirname(__DIR__, 2) . '/public' . $media['path'];
            if (file_exists($path)) @unlink($path);
            $this->db->delete('media', 'id = ?', [$id]);
        }
    }

    // ── Email Templates ───────────────────────────────────────

    public function getEmailTemplate(string $name): ?array
    {
        return $this->db->fetch("SELECT * FROM email_templates WHERE name = ?", [$name]) ?: null;
    }

    public function updateEmailTemplate(int $id, array $data): void
    {
        $data['body_html'] = $this->purifyHtml($data['body_html'] ?? '');
        $this->db->update('email_templates', [
            'subject'    => $data['subject'],
            'body_html'  => $data['body_html'],
            'variables'  => json_encode($data['variables'] ?? []),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$id]);
    }

    public function renderTemplate(string $name, array $vars): string
    {
        $tpl = $this->getEmailTemplate($name);
        if (!$tpl) return '';

        $html = $tpl['body_html'];
        foreach ($vars as $key => $value) {
            $html = str_replace('{{' . $key . '}}', htmlspecialchars((string)$value, ENT_QUOTES), $html);
        }
        return $html;
    }

    // ── Helpers ───────────────────────────────────────────────

    private function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[àáâãäå]/u', 'a', $text);
        $text = preg_replace('/[èéêë]/u', 'e', $text);
        $text = preg_replace('/[ìíîï]/u', 'i', $text);
        $text = preg_replace('/[òóôõö]/u', 'o', $text);
        $text = preg_replace('/[ùúûü]/u', 'u', $text);
        $text = preg_replace('/[ç]/u', 'c', $text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s-]+/', '-', $text);
        return trim($text, '-');
    }

    /**
     * HTMLPurifier wrapper (assumes autoload or manual require).
     * Falls back to strip_tags if library unavailable.
     */
    private function purifyHtml(string $html): string
    {
        if (class_exists('\HTMLPurifier')) {
            $config   = \HTMLPurifier_Config::createDefault();
            $config->set('HTML.Allowed', 'p,br,strong,em,ul,ol,li,h2,h3,h4,a[href|title],img[src|alt|width|height],table,thead,tbody,tr,th,td,blockquote,code,pre,span[style],div');
            $config->set('HTML.SafeIframe', true);
            $config->set('URI.SafeIframeRegexp', '%^https://www\.(youtube|vimeo)\.com%');
            $purifier = new \HTMLPurifier($config);
            return $purifier->purify($html);
        }
        // Fallback: strip all tags except safe subset
        return strip_tags($html, '<p><br><strong><em><ul><ol><li><h2><h3><h4><a><img><table><tr><th><td><blockquote><code><pre>');
    }
}
