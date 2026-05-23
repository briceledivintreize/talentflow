<?php
// src/Controllers/BaseController.php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

abstract class BaseController
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── Views ─────────────────────────────────────────────────

    protected function view(string $template, array $data = []): void
    {
        $cfg      = require dirname(__DIR__, 2) . '/config/app.php';
        $viewPath = $cfg['paths']['views'] . '/' . str_replace('.', '/', $template) . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("Vue introuvable : $template");
        }

        extract($data, EXTR_SKIP);
        require $viewPath;
    }

    // ── JSON responses ─────────────────────────────────────────

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function jsonSuccess(mixed $data = null, string $message = 'OK'): void
    {
        $this->json(['success' => true, 'message' => $message, 'data' => $data]);
    }

    protected function jsonError(string $message, int $status = 400, mixed $errors = null): void
    {
        $this->json(['success' => false, 'message' => $message, 'errors' => $errors], $status);
    }

    // ── Redirects ─────────────────────────────────────────────

    protected function redirect(string $url): never
    {
        header("Location: $url");
        exit;
    }

    protected function back(): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($ref);
    }

    // ── Input ─────────────────────────────────────────────────

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    // ── Flash messages ────────────────────────────────────────

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    protected function getFlash(): array
    {
        $flash = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flash;
    }

    // ── Validation ────────────────────────────────────────────

    protected function validate(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleStr) {
            $value = $data[$field] ?? null;
            foreach (explode('|', $ruleStr) as $rule) {
                [$ruleName, $param] = explode(':', $rule . ':') + [1 => null];
                $error = $this->applyRule($field, $value, $ruleName, $param);
                if ($error) { $errors[$field] = $error; break; }
            }
        }
        return $errors;
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param): ?string
    {
        return match($rule) {
            'required' => (empty($value) && $value !== '0') ? "Le champ «$field» est requis." : null,
            'email'    => $value && !filter_var($value, FILTER_VALIDATE_EMAIL) ? "Email invalide." : null,
            'min'      => $value && mb_strlen($value) < (int)$param ? "Minimum $param caractères requis." : null,
            'max'      => $value && mb_strlen($value) > (int)$param ? "Maximum $param caractères autorisés." : null,
            'numeric'  => $value && !is_numeric($value) ? "Valeur numérique requise." : null,
            'in'       => $value && !in_array($value, explode(',', $param ?? '')) ? "Valeur non autorisée." : null,
            default    => null,
        };
    }

    // ── CSRF ─────────────────────────────────────────────────

    protected function verifyCsrf(): void
    {
        Auth::verifyCsrf();
    }
}
