<?php
// config/app.php

return [
    'name'     => 'TalentFlow',
    'version'  => '1.0.0',
    'env'      => $_ENV['APP_ENV'] ?? 'production',
    'debug'    => ($_ENV['APP_ENV'] ?? 'production') === 'development',
    'url'      => $_ENV['APP_URL'] ?? 'https://talentflow.io',
    'timezone' => 'Europe/Paris',
    'locale'   => 'fr_FR',

    'session' => [
        'name'      => 'tf_session',
        'lifetime'  => 1800,           // 30 min inactivité
        'secure'    => true,
        'httponly'  => true,
        'samesite'  => 'Strict',
    ],

    'admin_session' => [
        'name'      => 'admin_session',
        'lifetime'  => 1800,
        'secure'    => true,
        'httponly'  => true,
        'samesite'  => 'Strict',
    ],

    'upload' => [
        'max_size'       => 10 * 1024 * 1024,   // 10 MB
        'allowed_mime'   => ['image/jpeg','image/png','image/webp','application/pdf','text/plain'],
        'path'           => __DIR__ . '/../public/uploads/',
    ],

    'security' => [
        'bcrypt_cost'       => 12,
        'rate_limit_window' => 900,   // 15 min
        'max_login_attempts'=> 5,
        'csrf_ttl'          => 3600,
    ],

    'paths' => [
        'root'       => dirname(__DIR__),
        'public'     => dirname(__DIR__) . '/public',
        'views'      => dirname(__DIR__) . '/src/Views',
        'cache'      => dirname(__DIR__) . '/storage/cache',
        'logs'       => dirname(__DIR__) . '/storage/logs',
    ],
];
