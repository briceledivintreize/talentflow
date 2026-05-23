<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Offres d'emploi — TalentFlow</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'DM Sans', sans-serif; background: #080f1e; color: #e2e8f0; }
    .card { background:#1e293b; border:1px solid #334155; border-radius:12px; }
    .form-input {
      width:100%; padding:9px 13px; border-radius:8px;
      background:#0f172a; border:1px solid #334155;
      color:#e2e8f0; font-size:14px; outline:none;
    }
    .form-input:focus { border-color:#3b6ef8; box-shadow:0 0 0 3px rgba(59,110,248,.15); }
    .badge { display:inline-flex;align-items:center;gap:4px;padding:2px 10px;border-radius:999px;font-size:11px;font-weight:600; }
  </style>
</head>
<body class="min-h-screen">

  <!-- Navbar -->
  <nav class="border-b border-slate-800 bg-slate-950/80 backdrop-blur-sm">
    <div class="max-w-5xl mx-auto px-6 h-14 flex items-center justify-between">
      <a href="/" class="flex items-center gap-2 font-bold text-white">
        <div class="w-7 h-7 rounded-lg bg-brand-500 flex items-center justify-center" style="background:#3b6ef8">
          <i data-lucide="zap" style="width:14px;height:14px;color:white;stroke-width:2.5"></i>
        </div>
        TalentFlow
      </a>
      <a href="/" class="text-sm text-slate-400 hover:text-white flex items-center gap-1 transition">
        <i data-lucide="arrow-left" style="width:13px;height:13px"></i> Accueil
      </a>
    </div>
  </nav>

  <div class="max-w-5xl mx-auto px-6 py-10">
    <h1 class="text-2xl font-bold text-white mb-2">Offres d'emploi</h1>
    <p class="text-slate-400 text-sm mb-8">Trouvez l'opportunité qui correspond à votre profil</p>

    <!-- Filter bar -->
    <div class="card p-4 mb-6 flex flex-wrap gap-3">
      <div class="relative flex-1 min-w-[180px]">
        <i data-lucide="search" style="width:13px;height:13px;position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#475569"></i>
        <input type="text" placeholder="Titre, compétence…" class="form-input pl-8 py-2 text-sm">
      </div>
      <select class="form-input py-2 text-sm" style="width:150px">
        <option>Tous les contrats</option>
        <option>CDI</option><option>CDD</option><option>Stage</option>
        <option>Freelance</option><option>Alternance</option>
      </select>
      <button class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white transition"
              style="background:#3b6ef8">
        <i data-lucide="filter" style="width:13px;height:13px"></i> Filtrer
      </button>
    </div>

    <!-- Job list placeholder -->
    <div class="space-y-4">
      <?php
      $placeholders = [
        ['title'=>'Développeur Full-Stack PHP/React','company'=>'InnovateTech','location'=>'Paris (Remote)','contract'=>'CDI','salary'=>'45k – 60k€'],
        ['title'=>'Data Analyst confirmé','company'=>'DataCorp','location'=>'Lyon','contract'=>'CDI','salary'=>'40k – 52k€'],
        ['title'=>'UX Designer Senior','company'=>'DesignHub','location'=>'Bordeaux','contract'=>'Freelance','salary'=>'450€/jour'],
      ];
      foreach ($placeholders as $job):
      ?>
      <a href="/jobs/1" class="card p-5 flex items-start justify-between gap-4 hover:border-slate-600 transition block">
        <div class="flex items-start gap-4">
          <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
               style="background:rgba(59,110,248,.12);border:1px solid rgba(59,110,248,.2)">
            <i data-lucide="briefcase" style="width:18px;height:18px;color:#3b6ef8"></i>
          </div>
          <div>
            <div class="font-semibold text-white"><?= $job['title'] ?></div>
            <div class="text-sm text-slate-400 mt-0.5"><?= $job['company'] ?></div>
            <div class="flex flex-wrap gap-2 mt-2">
              <span class="badge" style="background:rgba(59,110,248,.12);color:#93b4fd;border:1px solid rgba(59,110,248,.25)">
                <i data-lucide="map-pin" style="width:9px;height:9px"></i><?= $job['location'] ?>
              </span>
              <span class="badge" style="background:rgba(16,185,129,.1);color:#6ee7b7;border:1px solid rgba(16,185,129,.25)">
                <?= $job['contract'] ?>
              </span>
              <span class="badge" style="background:rgba(245,158,11,.1);color:#fde68a;border:1px solid rgba(245,158,11,.25)">
                <i data-lucide="banknote" style="width:9px;height:9px"></i><?= $job['salary'] ?>
              </span>
            </div>
          </div>
        </div>
        <div class="shrink-0">
          <i data-lucide="arrow-right" style="width:16px;height:16px;color:#475569"></i>
        </div>
      </a>
      <?php endforeach; ?>
    </div>

    <p class="text-center text-slate-600 text-sm mt-8">
      Les offres seront chargées depuis la base de données une fois les comptes recruteurs créés.
    </p>
  </div>

  <script>lucide.createIcons();</script>
</body>
</html>
