<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion — TalentFlow Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: { sans: ['"DM Sans"', 'sans-serif'] },
        colors: { brand: { 500:'#3b6ef8', 600:'#2451e0', 700:'#1c3fc0' } }
      }}
    }
  </script>
  <style>
    body { font-family: 'DM Sans', sans-serif; }
    .form-input {
      width:100%; padding:10px 14px; border-radius:8px;
      background:#0f172a; border:1px solid #334155;
      color:#e2e8f0; font-size:14px; outline:none; transition:border-color .15s;
    }
    .form-input:focus { border-color:#3b6ef8; box-shadow:0 0 0 3px rgba(59,110,248,.15); }
    .login-bg {
      background: radial-gradient(ellipse 100% 80% at 50% -20%, rgba(59,110,248,.15) 0%, transparent 60%),
                  #080f1e;
    }
    .grid-dots {
      background-image: radial-gradient(rgba(255,255,255,.05) 1px, transparent 1px);
      background-size: 24px 24px;
    }
  </style>
</head>
<body class="login-bg grid-dots h-full min-h-screen flex items-center justify-center p-4">

  <!-- Card -->
  <div class="w-full max-w-md">

    <!-- Logo -->
    <div class="text-center mb-8">
      <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-brand-500 shadow-lg mb-4"
           style="box-shadow: 0 0 40px rgba(59,110,248,.35)">
        <i data-lucide="zap" style="width:26px;height:26px;color:white;stroke-width:2.5"></i>
      </div>
      <h1 class="text-2xl font-bold text-white">TalentFlow Admin</h1>
      <p class="text-slate-400 text-sm mt-1">Connectez-vous à votre espace d'administration</p>
    </div>

    <!-- Form card -->
    <div style="background:#1e293b; border:1px solid #334155; border-radius:16px; padding:32px;">

      <?php if (!empty($error)): ?>
      <div class="flex items-center gap-3 p-3 rounded-lg bg-red-900/40 text-red-300 border border-red-800 text-sm mb-6">
        <i data-lucide="alert-circle" style="width:16px;height:16px;shrink:0"></i>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="/admin/login" id="loginForm">
        <input type="hidden" name="_csrf" value="<?= \App\Core\Auth::csrfToken() ?>">

        <div class="mb-5">
          <label class="block text-xs font-semibold text-slate-400 mb-2 uppercase tracking-wide">
            Adresse email
          </label>
          <div class="relative">
            <i data-lucide="mail" style="width:15px;height:15px;position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#475569"></i>
            <input type="email" name="email" required autocomplete="email"
              placeholder="admin@talentflow.io"
              class="form-input pl-10"
              value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>
        </div>

        <div class="mb-6">
          <label class="block text-xs font-semibold text-slate-400 mb-2 uppercase tracking-wide">
            Mot de passe
          </label>
          <div class="relative">
            <i data-lucide="lock" style="width:15px;height:15px;position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#475569"></i>
            <input type="password" name="password" id="passwordInput" required autocomplete="current-password"
              placeholder="••••••••"
              class="form-input pl-10 pr-10">
            <button type="button" onclick="togglePwd()" class="absolute right-12 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300" id="eyeBtn">
              <i data-lucide="eye" id="eyeIcon" style="width:15px;height:15px"></i>
            </button>
          </div>
        </div>

        <button type="submit" id="submitBtn"
          class="w-full py-3 rounded-xl font-semibold text-sm text-white transition-all duration-150"
          style="background:#3b6ef8">
          <span class="flex items-center justify-center gap-2">
            <i data-lucide="log-in" style="width:16px;height:16px"></i>
            Se connecter
          </span>
        </button>
      </form>
    </div>

    <!-- Security note -->
    <div class="flex items-center justify-center gap-2 mt-6 text-xs text-slate-600">
      <i data-lucide="shield" style="width:12px;height:12px"></i>
      Connexion sécurisée — Session expire après 30 min d'inactivité
    </div>
  </div>

  <script>
    lucide.createIcons();
    function togglePwd() {
      const inp = document.getElementById('passwordInput');
      const ic  = document.getElementById('eyeIcon');
      const show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      ic.setAttribute('data-lucide', show ? 'eye-off' : 'eye');
      lucide.createIcons();
    }
    document.getElementById('loginForm').addEventListener('submit', function() {
      const btn = document.getElementById('submitBtn');
      btn.disabled = true;
      btn.innerHTML = '<span class="flex items-center justify-center gap-2"><svg class="animate-spin" style="width:16px;height:16px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>Connexion…</span>';
    });
  </script>
</body>
</html>
