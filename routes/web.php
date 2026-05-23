<?php
// routes/web.php

use App\Core\Router;

$router = new Router();

// ── Admin ─────────────────────────────────────────────────────

$router->group('/admin', function (Router $r) {

    // Auth
    $r->get('/login',  [\App\Controllers\Admin\AuthController::class, 'loginForm']);
    $r->post('/login', [\App\Controllers\Admin\AuthController::class, 'login']);
    $r->get('/logout', [\App\Controllers\Admin\AuthController::class, 'logout']);

    // Dashboard
    $r->get('',             [\App\Controllers\Admin\DashboardController::class, 'index']);
    $r->get('/',            [\App\Controllers\Admin\DashboardController::class, 'index']);
    $r->get('/api/stats',   [\App\Controllers\Admin\DashboardController::class, 'apiStats']);
    $r->get('/api/charts',  [\App\Controllers\Admin\DashboardController::class, 'apiCharts']);

    // Users
    $r->get('/users',                    [\App\Controllers\Admin\UsersController::class, 'index']);
    $r->get('/users/export',             [\App\Controllers\Admin\UsersController::class, 'exportCsv']);
    $r->post('/users/bulk',              [\App\Controllers\Admin\UsersController::class, 'bulkAction']);
    $r->get('/users/{id}',               [\App\Controllers\Admin\UsersController::class, 'show']);
    $r->get('/users/{id}/edit',          [\App\Controllers\Admin\UsersController::class, 'edit']);
    $r->post('/users/{id}',              [\App\Controllers\Admin\UsersController::class, 'update']);
    $r->post('/users/{id}/suspend',      [\App\Controllers\Admin\UsersController::class, 'suspend']);
    $r->post('/users/{id}/restore',      [\App\Controllers\Admin\UsersController::class, 'restore']);
    $r->post('/users/{id}/delete',       [\App\Controllers\Admin\UsersController::class, 'delete']);

    // Content / CMS
    $r->get('/content/pages',             [\App\Controllers\Admin\ContentController::class, 'index']);
    $r->get('/content/pages/new',         [\App\Controllers\Admin\ContentController::class, 'create']);
    $r->post('/content/pages',            [\App\Controllers\Admin\ContentController::class, 'store']);
    $r->get('/content/pages/{id}/edit',   [\App\Controllers\Admin\ContentController::class, 'edit']);
    $r->post('/content/pages/{id}',       [\App\Controllers\Admin\ContentController::class, 'update']);
    $r->post('/content/pages/{id}/delete',[\App\Controllers\Admin\ContentController::class, 'delete']);
    $r->get('/content/media',             [\App\Controllers\Admin\ContentController::class, 'media']);
    $r->post('/content/media/upload',     [\App\Controllers\Admin\ContentController::class, 'uploadMedia']);
    $r->post('/content/media/{id}/delete',[\App\Controllers\Admin\ContentController::class, 'deleteMedia']);

    // Quiz
    $r->get('/quiz',                      [\App\Controllers\Admin\QuizController::class, 'index']);
    $r->get('/quiz/questions',            [\App\Controllers\Admin\QuizController::class, 'questions']);
    $r->post('/quiz/questions',           [\App\Controllers\Admin\QuizController::class, 'storeQuestion']);
    $r->post('/quiz/questions/{id}',      [\App\Controllers\Admin\QuizController::class, 'updateQuestion']);
    $r->post('/quiz/questions/{id}/delete',[\App\Controllers\Admin\QuizController::class, 'deleteQuestion']);
    $r->get('/quiz/results',              [\App\Controllers\Admin\QuizController::class, 'results']);
    $r->get('/quiz/results/export',       [\App\Controllers\Admin\QuizController::class, 'exportCsv']);

    // Settings
    $r->get('/settings',                          [\App\Controllers\Admin\SettingsController::class, 'index']);
    $r->post('/settings',                         [\App\Controllers\Admin\SettingsController::class, 'update']);
    $r->get('/settings/email-templates',          [\App\Controllers\Admin\SettingsController::class, 'emailTemplates']);
    $r->get('/settings/email-templates/{id}/edit',[\App\Controllers\Admin\SettingsController::class, 'editEmailTemplate']);
    $r->post('/settings/email-templates/{id}',    [\App\Controllers\Admin\SettingsController::class, 'updateEmailTemplate']);
    $r->get('/settings/roles',                    [\App\Controllers\Admin\SettingsController::class, 'roles']);
    $r->post('/settings/roles/{id}',              [\App\Controllers\Admin\SettingsController::class, 'updateRole']);

    // Audit
    $r->get('/audit',        [\App\Controllers\Admin\AuditController::class, 'index']);
    $r->get('/audit/export', [\App\Controllers\Admin\AuditController::class, 'exportCsv']);
    $r->post('/audit/purge', [\App\Controllers\Admin\AuditController::class, 'purge']);
});

// ── Front ─────────────────────────────────────────────────────

$router->get('/',          [\App\Controllers\Front\HomeController::class, 'index']);
$router->get('/jobs',      [\App\Controllers\Front\JobsController::class, 'index']);
$router->get('/jobs/{id}', [\App\Controllers\Front\JobsController::class, 'show']);
$router->get('/quiz/{id}', [\App\Controllers\Front\QuizController::class, 'start']);

return $router;
