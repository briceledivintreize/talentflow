# TalentFlow — Plateforme de candidatures intelligente

## Stack technique
- **Backend :** PHP 8.1+ (MVC natif, sans framework)
- **Base de données :** MySQL 8+ / MariaDB 10.6+
- **Frontend :** Tailwind CSS (CDN), Lucide Icons, Chart.js, TinyMCE
- **Sécurité :** CSRF, RBAC, sessions séparées, HTMLPurifier, rate-limiting

---

## Structure du projet

```
talent-platform/
├── config/             # app.php, database.php
├── public/             # Entrée HTTP (index.php, .htaccess)
│   └── assets/js/      # admin.js
├── routes/             # web.php — toutes les routes
├── sql/                # schema.sql
├── src/
│   ├── Controllers/
│   │   ├── Admin/      # Auth, Dashboard, Users, Content, Quiz, Settings, Audit
│   │   └── Front/      # Home, Jobs, Quiz public
│   ├── Core/           # Router, Database, Auth, AdminMiddleware, RBAC
│   ├── Services/       # QuizEngine, MatchService, CMSService, AuditLogger
│   └── Views/
│       ├── admin/      # layout, dashboard, users, cms, quiz, settings, audit, errors
│       └── errors/     # 404, 500
└── composer.json
```

---

## Installation

### 1. Cloner & dépendances
```bash
git clone https://github.com/votre-org/talentflow.git
cd talentflow
composer install
```

### 2. Base de données
```bash
mysql -u root -p -e "CREATE DATABASE talentflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p talentflow < sql/schema.sql
```

### 3. Configuration
```bash
cp .env.example .env
# Éditer .env avec vos paramètres DB, URL, etc.
```

### 4. Lancer en développement
```bash
composer start
# Accès : http://localhost:8000/admin
```

### 5. Production (Apache)
```apache
<VirtualHost *:443>
  ServerName talentflow.io
  DocumentRoot /var/www/talentflow/public
  <Directory /var/www/talentflow/public>
    AllowOverride All
    Require all granted
  </Directory>
</VirtualHost>
```

---

## Accès admin par défaut

Créer le premier super-admin via SQL :

```sql
INSERT INTO admin_roles (name, label, permissions) VALUES
('super_admin', 'Super Administrateur', '{"users.view":true,"users.create":true,...}');

INSERT INTO admin_users (role_id, email, password_hash, full_name) VALUES
(1, 'admin@talentflow.io', '$2y$12$...', 'Administrateur');
-- Générer le hash : php -r "echo password_hash('VotreMotDePasse', PASSWORD_BCRYPT, ['cost'=>12]);"
```

URL d'accès : `/admin/login`

---

## Modules disponibles

| Module | URL | Permission |
|--------|-----|------------|
| Dashboard | `/admin` | Tous |
| Utilisateurs | `/admin/users` | `users.view` |
| CMS / Pages | `/admin/content/pages` | `content.view` |
| Médiathèque | `/admin/content/media` | `content.view` |
| Quiz Manager | `/admin/quiz` | `quiz.manage` |
| Questions | `/admin/quiz/questions` | `quiz.manage` |
| Résultats | `/admin/quiz/results` | `quiz.manage` |
| Offres | `/admin/offers` | `offers.manage` |
| Paramètres | `/admin/settings` | `settings.manage` |
| Rôles & Perms | `/admin/settings/roles` | `roles.manage` |
| Templates Email | `/admin/settings/email-templates` | `settings.manage` |
| Audit & Logs | `/admin/audit` | `audit.view` |

---

## Sécurité

- **CSRF :** jeton sur tous les formulaires POST (`_csrf` ou header `X-CSRF-Token`)
- **Sessions admin :** cookie `admin_session` séparé, `Secure + HttpOnly + SameSite=Strict`
- **Inactivité :** déconnexion automatique après 30 min
- **Rate limiting :** 5 tentatives / 15 min sur `/admin/login`
- **RBAC :** permissions JSON par rôle, vérifiées sur chaque action
- **HTMLPurifier :** sanitisation WYSIWYG côté PHP
- **Audit logs :** toutes les actions sensibles tracées (suppression, rôle, settings)

---

## Architecture RBAC

```json
{
  "users.view":      true,
  "users.create":    true,
  "users.edit":      true,
  "users.delete":    false,
  "content.view":    true,
  "content.edit":    true,
  "content.delete":  false,
  "quiz.manage":     true,
  "offers.manage":   true,
  "settings.manage": false,
  "audit.view":      true,
  "roles.manage":    false
}
```

Le rôle `super_admin` bypasse toutes les vérifications de permission.
