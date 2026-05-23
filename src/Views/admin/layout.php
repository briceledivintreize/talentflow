<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= htmlspecialchars($pageTitle ?? 'Administration') ?> — TalentFlow</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            brand: {
              50:  '#f0f4ff', 100: '#e0eaff', 200: '#c2d4ff',
              300: '#93b4fd', 400: '#6090fa', 500: '#3b6ef8',
              600: '#2451e0', 700: '#1c3fc0', 800: '#1b329a',
              900: '#1c2e7a', 950: '#131e52',
            },
            surface: {
              50: '#f8fafc', 100: '#f1f5f9', 200: '#e2e8f0',
              700: '#334155', 800: '#1e293b', 850: '#172033',
              900: '#0f172a', 950: '#080f1e',
            },
          },
          fontFamily: {
            sans: ['"DM Sans"', 'system-ui', 'sans-serif'],
            mono: ['"JetBrains Mono"', 'monospace'],
          },
          boxShadow: {
            'soft': '0 2px 8px 0 rgba(0,0,0,.06), 0 1px 2px 0 rgba(0,0,0,.04)',
            'card': '0 1px 3px 0 rgba(0,0,0,.08), 0 1px 2px -1px rgba(0,0,0,.06)',
          },
        }
      }
    }
  </script>

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

  <!-- Lucide Icons -->
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

  <style>
    * { font-family: 'DM Sans', system-ui, sans-serif; }
    :root {
      --sidebar-w: 256px;
      --topbar-h: 64px;
      --brand: #3b6ef8;
      --brand-dark: #2451e0;
    }
    .sidebar-link {
      @apply flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-400
             hover:bg-white/6 hover:text-white transition-all duration-150 cursor-pointer;
    }
    .sidebar-link.active {
      @apply bg-brand-500/15 text-brand-300;
    }
    .sidebar-link .icon { @apply shrink-0 opacity-70; }
    .sidebar-link.active .icon { @apply opacity-100; }

    /* Scrollbar */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
    ::-webkit-scrollbar-thumb:hover { background: #475569; }

    /* Toast */
    #toast-container {
      position: fixed; bottom: 24px; right: 24px; z-index: 9999;
      display: flex; flex-direction: column; gap: 8px;
    }
    .toast {
      min-width: 280px; max-width: 400px;
      padding: 14px 18px; border-radius: 10px;
      display: flex; align-items: center; gap: 10px;
      font-size: 14px; font-weight: 500;
      box-shadow: 0 8px 24px rgba(0,0,0,.15);
      animation: toastIn .3s cubic-bezier(.34,1.56,.64,1);
    }
    .toast.success { background: #166534; color: #86efac; border: 1px solid #15803d; }
    .toast.error   { background: #7f1d1d; color: #fca5a5; border: 1px solid #991b1b; }
    .toast.info    { background: #1e3a5f; color: #93c5fd; border: 1px solid #1e40af; }
    .toast.warning { background: #713f12; color: #fde68a; border: 1px solid #92400e; }
    @keyframes toastIn {
      from { opacity:0; transform: translateY(12px) scale(.95); }
      to   { opacity:1; transform: translateY(0)    scale(1);   }
    }

    /* Table */
    .data-table { @apply w-full text-sm; }
    .data-table th {
      @apply text-xs font-semibold uppercase tracking-wide text-slate-400
             px-4 py-3 text-left bg-surface-800 border-b border-slate-700/50;
    }
    .data-table td {
      @apply px-4 py-3 border-b border-slate-800 text-slate-300 align-middle;
    }
    .data-table tbody tr:hover td { @apply bg-white/[0.02]; }

    /* Badge */
    .badge {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 2px 10px; border-radius: 999px;
      font-size: 11px; font-weight: 600; letter-spacing: .03em;
    }
    .badge-green   { background: #14532d22; color: #4ade80; border: 1px solid #166534; }
    .badge-red     { background: #7f1d1d22; color: #f87171; border: 1px solid #991b1b; }
    .badge-yellow  { background: #713f1222; color: #fbbf24; border: 1px solid #92400e; }
    .badge-blue    { background: #1e3a5f22; color: #60a5fa; border: 1px solid #1e40af; }
    .badge-gray    { background: #1e293b;   color: #94a3b8; border: 1px solid #334155; }

    /* Card */
    .admin-card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 12px;
      padding: 20px;
    }

    /* Form */
    .form-input {
      width: 100%; padding: 9px 13px; border-radius: 8px;
      background: #0f172a; border: 1px solid #334155;
      color: #e2e8f0; font-size: 14px;
      transition: border-color .15s;
      outline: none;
    }
    .form-input:focus { border-color: #3b6ef8; box-shadow: 0 0 0 3px rgba(59,110,248,.15); }
    .form-label {
      display: block; font-size: 13px; font-weight: 500;
      color: #94a3b8; margin-bottom: 6px;
    }

    /* Btn */
    .btn {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 8px 16px; border-radius: 8px;
      font-size: 13px; font-weight: 600;
      cursor: pointer; transition: all .15s;
      border: none; outline: none;
    }
    .btn-primary {
      background: #3b6ef8; color: #fff;
    }
    .btn-primary:hover { background: #2451e0; }
    .btn-secondary {
      background: #1e293b; color: #94a3b8;
      border: 1px solid #334155;
    }
    .btn-secondary:hover { background: #334155; color: #e2e8f0; }
    .btn-danger {
      background: #7f1d1d; color: #fca5a5;
      border: 1px solid #991b1b;
    }
    .btn-danger:hover { background: #991b1b; }
    .btn-sm { padding: 5px 11px; font-size: 12px; }
    .btn-icon { padding: 7px; }

    /* Sidebar group label */
    .nav-group-label {
      font-size: 10px; font-weight: 700; letter-spacing: .1em;
      text-transform: uppercase; color: #475569;
      padding: 16px 12px 6px;
    }
  </style>
</head>
<body class="bg-surface-950 text-slate-100 h-full overflow-x-hidden">

<!-- ════════════ SIDEBAR ════════════ -->
<aside id="sidebar"
  class="fixed top-0 left-0 h-full bg-surface-900 border-r border-slate-800
         flex flex-col z-50 transition-transform duration-200"
  style="width: var(--sidebar-w)">

  <!-- Logo -->
  <div class="flex items-center gap-3 px-5 h-16 border-b border-slate-800 shrink-0">
    <div class="w-8 h-8 rounded-lg bg-brand-500 flex items-center justify-center shrink-0">
      <i data-lucide="zap" class="text-white" style="width:16px;height:16px;stroke-width:2.5"></i>
    </div>
    <div class="min-w-0">
      <div class="font-bold text-white text-sm leading-tight">TalentFlow</div>
      <div class="text-xs text-slate-500 leading-tight">Administration</div>
    </div>
  </div>

  <!-- Nav -->
  <nav class="flex-1 overflow-y-auto px-3 py-2">

    <div class="nav-group-label">Principal</div>

    <a href="/admin" class="sidebar-link <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
      <i data-lucide="layout-dashboard" class="icon" style="width:17px;height:17px"></i>
      Tableau de bord
    </a>

    <div class="nav-group-label">Gestion</div>

    <a href="/admin/users" class="sidebar-link <?= ($currentPage ?? '') === 'users' ? 'active' : '' ?>">
      <i data-lucide="users" class="icon" style="width:17px;height:17px"></i>
      Utilisateurs
    </a>

    <a href="/admin/content/pages" class="sidebar-link <?= ($currentPage ?? '') === 'content' ? 'active' : '' ?>">
      <i data-lucide="file-text" class="icon" style="width:17px;height:17px"></i>
      Contenu / CMS
    </a>

    <!-- Quiz accordion -->
    <div x-data="{ open: <?= in_array($currentPage??'', ['quiz','questions','quiz-results']) ? 'true':'false' ?> }">
      <button onclick="this.nextElementSibling.classList.toggle('hidden');this.querySelector('[data-lucide=chevron-right]').style.transform = this.nextElementSibling.classList.contains('hidden') ? '' : 'rotate(90deg)'"
        class="sidebar-link w-full justify-between">
        <span class="flex items-center gap-3">
          <i data-lucide="brain" class="icon" style="width:17px;height:17px"></i>
          Quiz Manager
        </span>
        <i data-lucide="chevron-right" style="width:13px;height:13px;transition:transform .2s"></i>
      </button>
      <div class="hidden pl-4 mt-0.5 space-y-0.5">
        <a href="/admin/quiz" class="sidebar-link text-xs py-2 <?= ($currentPage??'')=='quiz'?'active':'' ?>">
          <i data-lucide="list" class="icon" style="width:14px;height:14px"></i> Quiz
        </a>
        <a href="/admin/quiz/questions" class="sidebar-link text-xs py-2 <?= ($currentPage??'')=='questions'?'active':'' ?>">
          <i data-lucide="circle-help" class="icon" style="width:14px;height:14px"></i> Questions
        </a>
        <a href="/admin/quiz/results" class="sidebar-link text-xs py-2 <?= ($currentPage??'')=='quiz-results'?'active':'' ?>">
          <i data-lucide="bar-chart-2" class="icon" style="width:14px;height:14px"></i> Résultats
        </a>
      </div>
    </div>

    <a href="/admin/offers" class="sidebar-link <?= ($currentPage ?? '') === 'offers' ? 'active' : '' ?>">
      <i data-lucide="briefcase" class="icon" style="width:17px;height:17px"></i>
      Offres & Candidatures
    </a>

    <div class="nav-group-label">Système</div>

    <a href="/admin/settings" class="sidebar-link <?= ($currentPage ?? '') === 'settings' ? 'active' : '' ?>">
      <i data-lucide="settings" class="icon" style="width:17px;height:17px"></i>
      Paramètres
    </a>

    <a href="/admin/audit" class="sidebar-link <?= ($currentPage ?? '') === 'audit' ? 'active' : '' ?>">
      <i data-lucide="shield-check" class="icon" style="width:17px;height:17px"></i>
      Audit & Logs
    </a>

  </nav>

  <!-- Admin profile -->
  <div class="px-3 py-4 border-t border-slate-800 shrink-0">
    <?php $admin = \App\Core\Auth::admin(); ?>
    <div class="flex items-center gap-3 px-2 py-2 rounded-lg hover:bg-white/5 transition cursor-pointer">
      <div class="w-8 h-8 rounded-full bg-brand-700 flex items-center justify-center text-xs font-bold text-white shrink-0">
        <?= strtoupper(substr($admin['name'] ?? 'A', 0, 1)) ?>
      </div>
      <div class="flex-1 min-w-0">
        <div class="text-xs font-semibold text-slate-200 truncate"><?= htmlspecialchars($admin['name'] ?? '') ?></div>
        <div class="text-xs text-slate-500 truncate"><?= htmlspecialchars($admin['role'] ?? '') ?></div>
      </div>
      <a href="/admin/logout" title="Déconnexion" class="text-slate-500 hover:text-red-400 transition">
        <i data-lucide="log-out" style="width:15px;height:15px"></i>
      </a>
    </div>
  </div>
</aside>

<!-- ════════════ MAIN WRAPPER ════════════ -->
<div style="margin-left: var(--sidebar-w); min-height: 100vh; display: flex; flex-direction: column;">

  <!-- TOPBAR -->
  <header class="sticky top-0 z-40 h-16 bg-surface-950/80 backdrop-blur-sm border-b border-slate-800
                 flex items-center justify-between px-6 shrink-0">
    <div class="flex items-center gap-3">
      <!-- Mobile toggle -->
      <button onclick="document.getElementById('sidebar').classList.toggle('-translate-x-full')"
        class="lg:hidden btn btn-icon btn-secondary">
        <i data-lucide="menu" style="width:16px;height:16px"></i>
      </button>

      <!-- Breadcrumbs -->
      <nav class="flex items-center gap-1.5 text-sm">
        <a href="/admin" class="text-slate-500 hover:text-slate-300 transition">Admin</a>
        <?php if (!empty($breadcrumbs)): ?>
          <?php foreach ($breadcrumbs as $i => $crumb): ?>
            <i data-lucide="chevron-right" style="width:12px;height:12px;color:#475569"></i>
            <?php if ($i < count($breadcrumbs) - 1): ?>
              <a href="<?= $crumb['url'] ?>" class="text-slate-500 hover:text-slate-300 transition">
                <?= htmlspecialchars($crumb['label']) ?>
              </a>
            <?php else: ?>
              <span class="text-slate-200 font-medium"><?= htmlspecialchars($crumb['label']) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </nav>
    </div>

    <div class="flex items-center gap-3">
      <!-- Search -->
      <div class="relative hidden md:block">
        <i data-lucide="search" style="width:14px;height:14px;position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#475569"></i>
        <input type="text" placeholder="Recherche rapide…"
          class="form-input pl-8 py-2 text-xs w-56"
          style="background:#0f172a">
      </div>

      <!-- Notifications -->
      <button class="btn btn-icon btn-secondary relative">
        <i data-lucide="bell" style="width:16px;height:16px"></i>
        <?php if (!empty($systemAlerts)): ?>
          <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-red-500"></span>
        <?php endif; ?>
      </button>

      <!-- Front link -->
      <a href="/" target="_blank" class="btn btn-secondary btn-sm">
        <i data-lucide="external-link" style="width:13px;height:13px"></i>
        Voir le site
      </a>
    </div>
  </header>

  <!-- FLASH MESSAGES -->
  <?php
  $flashes = $_SESSION['flash'] ?? [];
  unset($_SESSION['flash']);
  ?>
  <?php if (!empty($flashes)): ?>
  <div class="px-6 pt-4 space-y-2">
    <?php foreach ($flashes as $f): ?>
    <div class="flex items-center gap-3 p-3 rounded-lg text-sm font-medium
      <?= $f['type'] === 'success' ? 'bg-green-900/40 text-green-300 border border-green-800' : '' ?>
      <?= $f['type'] === 'error'   ? 'bg-red-900/40 text-red-300 border border-red-800' : '' ?>
      <?= $f['type'] === 'info'    ? 'bg-blue-900/40 text-blue-300 border border-blue-800' : '' ?>">
      <i data-lucide="<?= $f['type'] === 'success' ? 'check-circle' : ($f['type'] === 'error' ? 'alert-circle' : 'info') ?>"
         style="width:15px;height:15px;shrink:0"></i>
      <?= htmlspecialchars($f['message']) ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- PAGE CONTENT -->
  <main class="flex-1 p-6">
    <?php require $contentView ?? dirname(__FILE__) . '/../errors/404.php'; ?>
  </main>

  <!-- FOOTER -->
  <footer class="px-6 py-4 border-t border-slate-800 text-xs text-slate-600 flex justify-between">
    <span>TalentFlow Admin v1.0.0</span>
    <span><?= date('Y') ?> &copy; Tous droits réservés</span>
  </footer>
</div>

<!-- TOAST CONTAINER -->
<div id="toast-container"></div>

<!-- ════════════ SCRIPTS ════════════ -->
<script src="/assets/js/admin.js"></script>
<script>
  // Init Lucide icons
  lucide.createIcons();

  // CSRF token available globally
  window.CSRF_TOKEN = '<?= \App\Core\Auth::csrfToken() ?>';
</script>
</body>
</html>
