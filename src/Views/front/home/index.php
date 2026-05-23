<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalentFlow — Plateforme de candidatures intelligente</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script>
    tailwind.config = {
      theme: { extend: {
        fontFamily: { sans: ['"DM Sans"', 'sans-serif'] },
        colors: {
          brand: { 500:'#3b6ef8', 600:'#2451e0', 700:'#1c3fc0' }
        }
      }}
    }
  </script>
  <style>
    body { font-family: 'DM Sans', sans-serif; }
    .hero-bg {
      background: radial-gradient(ellipse 80% 60% at 50% -10%, rgba(59,110,248,.18) 0%, transparent 70%), #080f1e;
    }
    .grid-dots {
      background-image: radial-gradient(rgba(255,255,255,.04) 1px, transparent 1px);
      background-size: 28px 28px;
    }
    .card {
      background: #1e293b;
      border: 1px solid #334155;
      border-radius: 16px;
    }
    .btn-primary {
      background: #3b6ef8; color: #fff;
      padding: 12px 28px; border-radius: 10px;
      font-weight: 600; font-size: 15px;
      display: inline-flex; align-items: center; gap: 8px;
      transition: background .15s;
    }
    .btn-primary:hover { background: #2451e0; }
    .btn-outline {
      border: 1px solid #334155; color: #94a3b8;
      padding: 12px 28px; border-radius: 10px;
      font-weight: 600; font-size: 15px;
      display: inline-flex; align-items: center; gap: 8px;
      transition: all .15s;
    }
    .btn-outline:hover { border-color: #3b6ef8; color: #fff; }
    .stat-card {
      background: #1e293b; border: 1px solid #334155;
      border-radius: 12px; padding: 24px;
      text-align: center;
    }
  </style>
</head>
<body class="hero-bg grid-dots text-slate-100 min-h-screen">

  <!-- NAVBAR -->
  <nav class="fixed top-0 left-0 right-0 z-50 border-b border-slate-800/60 backdrop-blur-md"
       style="background: rgba(8,15,30,.8)">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-brand-500 flex items-center justify-center">
          <i data-lucide="zap" style="width:16px;height:16px;color:white;stroke-width:2.5"></i>
        </div>
        <span class="font-bold text-white text-lg">TalentFlow</span>
      </div>
      <div class="hidden md:flex items-center gap-6 text-sm text-slate-400">
        <a href="/jobs" class="hover:text-white transition">Offres d'emploi</a>
        <a href="#how" class="hover:text-white transition">Comment ça marche</a>
        <a href="#features" class="hover:text-white transition">Fonctionnalités</a>
      </div>
      <div class="flex items-center gap-3">
        <a href="/admin/login" class="btn-outline" style="padding:8px 18px;font-size:13px">
          <i data-lucide="shield" style="width:14px;height:14px"></i>
          Admin
        </a>
      </div>
    </div>
  </nav>

  <!-- HERO -->
  <section class="pt-36 pb-24 px-6 text-center max-w-4xl mx-auto">
    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold mb-8"
         style="background: rgba(59,110,248,.12); border:1px solid rgba(59,110,248,.25); color:#93b4fd">
      <i data-lucide="sparkles" style="width:12px;height:12px"></i>
      Plateforme propulsée par l'IA adaptative
    </div>

    <h1 class="text-5xl md:text-6xl font-bold text-white mb-6 leading-tight">
      Trouvez le talent<br>
      <span style="color:#3b6ef8">parfaitement adapté</span>
    </h1>

    <p class="text-lg text-slate-400 max-w-2xl mx-auto mb-10">
      TalentFlow connecte les candidats aux meilleures opportunités grâce à un
      quiz adaptatif intelligent qui évalue les compétences réelles — pas seulement un CV.
    </p>

    <div class="flex flex-wrap items-center justify-center gap-4">
      <a href="/jobs" class="btn-primary">
        <i data-lucide="briefcase" style="width:16px;height:16px"></i>
        Voir les offres
      </a>
      <a href="#how" class="btn-outline">
        Comment ça marche
        <i data-lucide="arrow-down" style="width:15px;height:15px"></i>
      </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-3 gap-4 mt-20 max-w-xl mx-auto">
      <div class="stat-card">
        <div class="text-3xl font-bold text-white">2 400+</div>
        <div class="text-xs text-slate-500 mt-1">Candidats actifs</div>
      </div>
      <div class="stat-card">
        <div class="text-3xl font-bold text-white">380+</div>
        <div class="text-xs text-slate-500 mt-1">Offres publiées</div>
      </div>
      <div class="stat-card">
        <div class="text-3xl font-bold text-white">94%</div>
        <div class="text-xs text-slate-500 mt-1">Taux de satisfaction</div>
      </div>
    </div>
  </section>

  <!-- HOW IT WORKS -->
  <section id="how" class="py-20 px-6 max-w-5xl mx-auto">
    <div class="text-center mb-14">
      <h2 class="text-3xl font-bold text-white mb-3">Comment ça marche</h2>
      <p class="text-slate-400">Un processus simple et transparent en 3 étapes</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <?php
      $steps = [
        ['icon'=>'user-plus',   'title'=>'Créez votre profil', 'desc'=>'Renseignez votre expérience et vos compétences en quelques minutes.'],
        ['icon'=>'brain',       'title'=>'Passez le quiz adaptatif', 'desc'=>"Notre IA évalue vos compétences réelles avec des questions qui s'adaptent à votre niveau."],
        ['icon'=>'handshake',   'title'=>'Soyez mis en relation', 'desc'=>'Notre algorithme de matching vous connecte aux offres qui correspondent vraiment à votre profil.'],
      ];
      foreach ($steps as $i => $s):
      ?>
      <div class="card p-6">
        <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-5"
             style="background:rgba(59,110,248,.12);border:1px solid rgba(59,110,248,.2)">
          <i data-lucide="<?= $s['icon'] ?>" style="width:20px;height:20px;color:#3b6ef8"></i>
        </div>
        <div class="text-xs font-bold text-slate-600 mb-2">Étape <?= $i+1 ?></div>
        <h3 class="font-semibold text-white mb-2"><?= $s['title'] ?></h3>
        <p class="text-sm text-slate-400 leading-relaxed"><?= $s['desc'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- FEATURES -->
  <section id="features" class="py-20 px-6 max-w-5xl mx-auto">
    <div class="text-center mb-14">
      <h2 class="text-3xl font-bold text-white mb-3">Fonctionnalités clés</h2>
      <p class="text-slate-400">Tout ce dont vous avez besoin pour recruter ou postuler intelligemment</p>
    </div>
    <div class="grid md:grid-cols-2 gap-5">
      <?php
      $features = [
        ['icon'=>'brain',          'color'=>'#8b5cf6', 'title'=>'Quiz adaptatif IA',         'desc'=>"Les questions s'adaptent automatiquement à votre niveau de compétences."],
        ['icon'=>'target',         'color'=>'#3b6ef8', 'title'=>'Matching intelligent',       'desc'=>'Algorithme de correspondance multi-critères pour des suggestions pertinentes.'],
        ['icon'=>'shield-check',   'color'=>'#10b981', 'title'=>'Sécurisé & confidentiel',   'desc'=>'Vos données sont protégées et votre candidature reste confidentielle.'],
        ['icon'=>'bar-chart-2',    'color'=>'#f59e0b', 'title'=>'Résultats détaillés',        'desc'=>'Rapports complets sur vos performances et vos axes de progression.'],
      ];
      foreach ($features as $f):
      ?>
      <div class="card p-6 flex items-start gap-4">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
             style="background:<?= $f['color'] ?>20;border:1px solid <?= $f['color'] ?>40">
          <i data-lucide="<?= $f['icon'] ?>" style="width:18px;height:18px;color:<?= $f['color'] ?>"></i>
        </div>
        <div>
          <h3 class="font-semibold text-white mb-1"><?= $f['title'] ?></h3>
          <p class="text-sm text-slate-400 leading-relaxed"><?= $f['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- CTA -->
  <section class="py-20 px-6 text-center">
    <div class="max-w-2xl mx-auto card p-12"
         style="background:linear-gradient(135deg,rgba(59,110,248,.15),rgba(139,92,246,.1))">
      <h2 class="text-3xl font-bold text-white mb-4">Prêt à commencer ?</h2>
      <p class="text-slate-400 mb-8">Rejoignez des milliers de candidats et recruteurs qui font confiance à TalentFlow.</p>
      <a href="/jobs" class="btn-primary">
        <i data-lucide="rocket" style="width:16px;height:16px"></i>
        Découvrir les offres
      </a>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="border-t border-slate-800 py-8 px-6 text-center text-xs text-slate-600">
    <div class="flex items-center justify-center gap-2 mb-2">
      <div class="w-5 h-5 rounded bg-brand-500 flex items-center justify-center">
        <i data-lucide="zap" style="width:10px;height:10px;color:white"></i>
      </div>
      <span class="font-semibold text-slate-400">TalentFlow</span>
    </div>
    <p>&copy; <?= date('Y') ?> TalentFlow. Tous droits réservés.</p>
  </footer>

  <script>lucide.createIcons();</script>
</body>
</html>
