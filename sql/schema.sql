-- ============================================================
-- TalentFlow Platform - Schéma de base de données complet
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ─────────────────────────────────────────────
-- RBAC & Administration
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `admin_roles` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`        VARCHAR(60) NOT NULL UNIQUE,
  `label`       VARCHAR(100) NOT NULL,
  `permissions` JSON NOT NULL,
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_roles` (`name`, `label`, `permissions`) VALUES
('super_admin', 'Super Administrateur', '{"users.view":true,"users.create":true,"users.edit":true,"users.delete":true,"content.view":true,"content.edit":true,"content.delete":true,"quiz.manage":true,"offers.manage":true,"settings.manage":true,"audit.view":true,"roles.manage":true}'),
('editor',      'Éditeur de Contenu',   '{"users.view":true,"users.create":false,"users.edit":false,"users.delete":false,"content.view":true,"content.edit":true,"content.delete":false,"quiz.manage":true,"offers.manage":false,"settings.manage":false,"audit.view":false,"roles.manage":false}'),
('moderator',   'Modérateur',           '{"users.view":true,"users.create":false,"users.edit":true,"users.delete":false,"content.view":true,"content.edit":false,"content.delete":false,"quiz.manage":false,"offers.manage":true,"settings.manage":false,"audit.view":true,"roles.manage":false}'),
('support',     'Support Client',       '{"users.view":true,"users.create":false,"users.edit":false,"users.delete":false,"content.view":true,"content.edit":false,"content.delete":false,"quiz.manage":false,"offers.manage":false,"settings.manage":false,"audit.view":false,"roles.manage":false}');

-- ─────────────────────────────────────────────
-- Utilisateurs Admin
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id`         INT UNSIGNED NOT NULL,
  `email`           VARCHAR(191) NOT NULL UNIQUE,
  `password_hash`   VARCHAR(255) NOT NULL,
  `full_name`       VARCHAR(150) NOT NULL,
  `avatar`          VARCHAR(255) DEFAULT NULL,
  `is_active`       TINYINT(1) NOT NULL DEFAULT 1,
  `two_fa_secret`   VARCHAR(255) DEFAULT NULL,
  `last_login_at`   DATETIME DEFAULT NULL,
  `last_login_ip`   VARCHAR(45) DEFAULT NULL,
  `login_attempts`  TINYINT UNSIGNED DEFAULT 0,
  `locked_until`    DATETIME DEFAULT NULL,
  `created_at`      DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `admin_roles`(`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Utilisateurs Publics (Candidats / Recruteurs)
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email`         VARCHAR(191) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name`    VARCHAR(100) NOT NULL,
  `last_name`     VARCHAR(100) NOT NULL,
  `phone`         VARCHAR(20) DEFAULT NULL,
  `role`          ENUM('candidate','recruiter') NOT NULL DEFAULT 'candidate',
  `status`        ENUM('active','suspended','pending') NOT NULL DEFAULT 'pending',
  `avatar`        VARCHAR(255) DEFAULT NULL,
  `bio`           TEXT DEFAULT NULL,
  `verified_at`   DATETIME DEFAULT NULL,
  `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- CMS
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `pages` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug`          VARCHAR(191) NOT NULL UNIQUE,
  `title`         VARCHAR(255) NOT NULL,
  `content`       LONGTEXT NOT NULL,
  `meta_title`    VARCHAR(255) DEFAULT NULL,
  `meta_desc`     VARCHAR(320) DEFAULT NULL,
  `status`        ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `author_id`     INT UNSIGNED DEFAULT NULL,
  `version`       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`author_id`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `page_versions` (
  `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `page_id`   INT UNSIGNED NOT NULL,
  `version`   SMALLINT UNSIGNED NOT NULL,
  `content`   LONGTEXT NOT NULL,
  `saved_by`  INT UNSIGNED DEFAULT NULL,
  `saved_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`page_id`) REFERENCES `pages`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Médias
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `media` (
  `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `filename`      VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `path`          VARCHAR(500) NOT NULL,
  `mime`          VARCHAR(100) NOT NULL,
  `size`          INT UNSIGNED NOT NULL,
  `uploaded_by`   INT UNSIGNED DEFAULT NULL,
  `created_at`    DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Paramètres Globaux
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `settings` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `key`        VARCHAR(100) NOT NULL UNIQUE,
  `value`      TEXT NOT NULL,
  `type`       ENUM('string','integer','boolean','json','text') NOT NULL DEFAULT 'string',
  `group`      VARCHAR(60) NOT NULL DEFAULT 'general',
  `label`      VARCHAR(150) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`key`, `value`, `type`, `group`, `label`) VALUES
('site_name',          'TalentFlow',                    'string',  'general',  'Nom du site'),
('site_tagline',       'Plateforme de candidatures intelligente', 'string', 'general', 'Slogan'),
('site_email',         'contact@talentflow.io',         'string',  'general',  'Email de contact'),
('maintenance_mode',   '0',                             'boolean', 'general',  'Mode maintenance'),
('smtp_host',          'smtp.mailgun.org',              'string',  'email',    'Serveur SMTP'),
('smtp_port',          '587',                           'integer', 'email',    'Port SMTP'),
('smtp_user',          '',                              'string',  'email',    'Utilisateur SMTP'),
('smtp_pass',          '',                              'string',  'email',    'Mot de passe SMTP'),
('smtp_from_name',     'TalentFlow',                    'string',  'email',    'Nom expéditeur'),
('two_fa_required',    '0',                             'boolean', 'security', '2FA obligatoire admin'),
('max_login_attempts', '5',                             'integer', 'security', 'Tentatives max login'),
('session_lifetime',   '1800',                          'integer', 'security', 'Durée session (secondes)'),
('csp_header',         '1',                             'boolean', 'security', 'Activer CSP'),
('audit_retention_days','90',                           'integer', 'audit',    'Rétention logs (jours)');

-- ─────────────────────────────────────────────
-- Templates Email
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `email_templates` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(100) NOT NULL UNIQUE,
  `subject`    VARCHAR(255) NOT NULL,
  `body_html`  LONGTEXT NOT NULL,
  `variables`  JSON DEFAULT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `email_templates` (`name`, `subject`, `body_html`, `variables`) VALUES
('welcome',          'Bienvenue sur TalentFlow, {{user.first_name}} !',
 '<h2>Bonjour {{user.first_name}},</h2><p>Votre compte a été créé avec succès.</p><p><a href="{{confirm_url}}">Confirmer mon compte</a></p>',
 '["user.first_name","user.email","confirm_url"]'),
('password_reset',   'Réinitialisation de votre mot de passe',
 '<h2>Bonjour {{user.first_name}},</h2><p>Cliquez ci-dessous pour réinitialiser votre mot de passe :</p><p><a href="{{reset_url}}">Réinitialiser</a></p>',
 '["user.first_name","reset_url","expires_in"]'),
('application_received','Candidature reçue - {{offer.title}}',
 '<h2>Bonjour {{user.first_name}},</h2><p>Votre candidature pour <strong>{{offer.title}}</strong> a bien été reçue.</p>',
 '["user.first_name","offer.title","application_id"]');

-- ─────────────────────────────────────────────
-- Quiz
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `quiz_categories` (
  `id`         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name`       VARCHAR(150) NOT NULL,
  `slug`       VARCHAR(191) NOT NULL UNIQUE,
  `icon`       VARCHAR(50) DEFAULT NULL,
  `color`      VARCHAR(7) DEFAULT '#6366f1',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `questions` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `category_id`  INT UNSIGNED NOT NULL,
  `body`         TEXT NOT NULL,
  `type`         ENUM('mcq','open','scale','boolean','code') NOT NULL DEFAULT 'mcq',
  `difficulty`   TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1-5',
  `points`       SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `options`      JSON DEFAULT NULL,
  `correct`      JSON DEFAULT NULL,
  `explanation`  TEXT DEFAULT NULL,
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `quiz_categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quizzes` (
  `id`             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title`          VARCHAR(255) NOT NULL,
  `description`    TEXT DEFAULT NULL,
  `category_id`    INT UNSIGNED DEFAULT NULL,
  `adaptive`       TINYINT(1) NOT NULL DEFAULT 1,
  `time_limit`     SMALLINT UNSIGNED DEFAULT NULL COMMENT 'minutes',
  `passing_score`  TINYINT UNSIGNED NOT NULL DEFAULT 70,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `created_by`     INT UNSIGNED DEFAULT NULL,
  `created_at`     DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `quiz_categories`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `quiz_sessions` (
  `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `quiz_id`     INT UNSIGNED NOT NULL,
  `user_id`     INT UNSIGNED NOT NULL,
  `score`       DECIMAL(5,2) DEFAULT NULL,
  `status`      ENUM('in_progress','completed','abandoned') NOT NULL DEFAULT 'in_progress',
  `answers`     JSON DEFAULT NULL,
  `started_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  `finished_at` DATETIME DEFAULT NULL,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Offres & Candidatures
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `offers` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `recruiter_id` INT UNSIGNED NOT NULL,
  `title`        VARCHAR(255) NOT NULL,
  `description`  LONGTEXT NOT NULL,
  `location`     VARCHAR(150) DEFAULT NULL,
  `contract`     ENUM('CDI','CDD','Stage','Freelance','Alternance') NOT NULL DEFAULT 'CDI',
  `salary_min`   DECIMAL(10,2) DEFAULT NULL,
  `salary_max`   DECIMAL(10,2) DEFAULT NULL,
  `quiz_id`      INT UNSIGNED DEFAULT NULL,
  `status`       ENUM('draft','published','closed','archived') NOT NULL DEFAULT 'draft',
  `expires_at`   DATE DEFAULT NULL,
  `created_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`recruiter_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `applications` (
  `id`           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `offer_id`     INT UNSIGNED NOT NULL,
  `candidate_id` INT UNSIGNED NOT NULL,
  `cv_media_id`  INT UNSIGNED DEFAULT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `quiz_session` INT UNSIGNED DEFAULT NULL,
  `match_score`  DECIMAL(5,2) DEFAULT NULL,
  `status`       ENUM('pending','reviewing','shortlisted','rejected','hired') NOT NULL DEFAULT 'pending',
  `notes`        TEXT DEFAULT NULL,
  `applied_at`   DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_application` (`offer_id`, `candidate_id`),
  FOREIGN KEY (`offer_id`) REFERENCES `offers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`candidate_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Audit Logs
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id`          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id`     INT UNSIGNED DEFAULT NULL,
  `user_type`   ENUM('admin','public') NOT NULL DEFAULT 'admin',
  `action`      VARCHAR(100) NOT NULL,
  `entity`      VARCHAR(100) DEFAULT NULL,
  `entity_id`   INT UNSIGNED DEFAULT NULL,
  `old_values`  JSON DEFAULT NULL,
  `new_values`  JSON DEFAULT NULL,
  `ip`          VARCHAR(45) DEFAULT NULL,
  `user_agent`  VARCHAR(500) DEFAULT NULL,
  `created_at`  DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id`   (`user_id`),
  INDEX `idx_action`    (`action`),
  INDEX `idx_entity`    (`entity`, `entity_id`),
  INDEX `idx_created`   (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- Admin Sessions
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `admin_sessions` (
  `id`         CHAR(64) PRIMARY KEY,
  `admin_id`   INT UNSIGNED NOT NULL,
  `ip`         VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(500) DEFAULT NULL,
  `data`       TEXT DEFAULT NULL,
  `last_active` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- CSRF Tokens
-- ─────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `csrf_tokens` (
  `token`      CHAR(64) PRIMARY KEY,
  `session_id` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  INDEX `idx_session` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
