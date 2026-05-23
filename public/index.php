<?php
// public/index.php

declare(strict_types=1);

// ── Autoload ──────────────────────────────────────────────────
spl_autoload_register(function (string $class): void {
    $base = dirname(__DIR__) . '/src/';
    $file = $base . str_replace(['App\\', '\\'], ['', '/'], $class) . '.php';
    if (file_exists($file)) require_once $file;
});

// ── Environment ───────────────────────────────────────────────
$env = dirname(__DIR__) . '/.env';
if (file_exists($env)) {
    foreach (file($env, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        [$k, $v] = explode('=', $line, 2) + ['', ''];
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$config = require dirname(__DIR__) . '/config/app.php';

// ── Security headers ─────────────────────────────────────────
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), camera=(), microphone=()');

if (!$config['debug'] && !headers_sent()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self'");
}

// ── Timezone ─────────────────────────────────────────────────
date_default_timezone_set($config['timezone']);

// ── Session ───────────────────────────────────────────────────
// Choose session based on path
$isAdmin = str_starts_with($_SERVER['REQUEST_URI'] ?? '/', '/admin');
$sessCfg = $isAdmin ? $config['admin_session'] : $config['session'];

if (session_status() === PHP_SESSION_NONE) {
    $cookieParams = [
        'lifetime' => 0,
        'path'     => $isAdmin ? '/admin' : '/',
        'domain'   => '',
        'secure'   => $sessCfg['secure'] && (($_SERVER['HTTPS'] ?? '') !== ''),
        'httponly' => $sessCfg['httponly'],
        'samesite' => $sessCfg['samesite'],
    ];
    session_set_cookie_params($cookieParams);
    session_name($sessCfg['name']);
    session_start();
    session_regenerate_id(false);
}

// ── Maintenance mode ──────────────────────────────────────────
if (!$isAdmin) {
    try {
        $db   = \App\Core\Database::getInstance();
        $mode = $db->fetchColumn("SELECT value FROM settings WHERE `key`='maintenance_mode'");
        if ($mode === '1') {
            http_response_code(503);
            require dirname(__DIR__) . '/src/Views/front/maintenance.php';
            exit;
        }
    } catch (\Throwable) { /* DB not ready yet */ }
}

// ── Dispatch ──────────────────────────────────────────────────
try {
    $router = require dirname(__DIR__) . '/routes/web.php';
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'],
        parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)
    );
} catch (\Throwable $e) {
    if ($config['debug']) {
        echo '<pre><b>' . get_class($e) . '</b>: ' . htmlspecialchars($e->getMessage()) . "\n\n";
        echo htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        require dirname(__DIR__) . '/src/Views/errors/500.php';
    }
}
