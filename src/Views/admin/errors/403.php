<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 — Accès refusé | TalentFlow</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>body { font-family: 'DM Sans', sans-serif; }</style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-6">
  <div class="text-center max-w-md">
    <div class="w-20 h-20 rounded-2xl bg-red-900/30 border border-red-800 flex items-center justify-center mx-auto mb-6">
      <i data-lucide="shield-off" style="width:36px;height:36px;color:#f87171"></i>
    </div>
    <div class="text-6xl font-bold text-red-500 mb-2">403</div>
    <h1 class="text-xl font-semibold text-white mb-2">Accès refusé</h1>
    <p class="text-slate-400 text-sm mb-8">
      Vous ne disposez pas des permissions nécessaires pour accéder à cette ressource.
    </p>
    <div class="flex gap-3 justify-center">
      <a href="/admin" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-slate-800 text-slate-200 text-sm font-medium hover:bg-slate-700 transition">
        <i data-lucide="layout-dashboard" style="width:14px;height:14px"></i> Tableau de bord
      </a>
      <a href="javascript:history.back()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-brand-500/15 text-brand-300 text-sm font-medium hover:bg-brand-500/25 transition"
         style="border:1px solid rgba(59,110,248,.3)">
        <i data-lucide="arrow-left" style="width:14px;height:14px"></i> Retour
      </a>
    </div>
  </div>
  <script>lucide.createIcons();</script>
</body>
</html>
