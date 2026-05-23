<?php
$pageTitle   = 'Tableau de bord';
$currentPage = 'dashboard';
$breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/admin']];
ob_start();
?>

<!-- KPI GRID -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

  <?php
  $kpis = [
    ['label'=>'Utilisateurs', 'value'=>$stats['users_total'], 'sub'=>'+' . $stats['users_new_7d'] . ' cette semaine',
     'icon'=>'users', 'color'=>'#3b6ef8', 'bg'=>'rgba(59,110,248,.12)'],
    ['label'=>'Offres publiées', 'value'=>$stats['offers_published'], 'sub'=>$stats['offers_total'] . ' au total',
     'icon'=>'briefcase', 'color'=>'#10b981', 'bg'=>'rgba(16,185,129,.12)'],
    ['label'=>'Candidatures', 'value'=>$stats['applications_total'], 'sub'=>'+' . $stats['applications_7d'] . ' (7j)',
     'icon'=>'file-user', 'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.12)'],
    ['label'=>'Score moy. Quiz', 'value'=>$stats['quiz_avg_score'] . '%', 'sub'=>$stats['quiz_completed'] . ' quiz complétés',
     'icon'=>'brain', 'color'=>'#8b5cf6', 'bg'=>'rgba(139,92,246,.12)'],
  ];
  foreach ($kpis as $kpi): ?>
  <div class="admin-card flex items-start gap-4">
    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
         style="background:<?= $kpi['bg'] ?>">
      <i data-lucide="<?= $kpi['icon'] ?>" style="width:18px;height:18px;color:<?= $kpi['color'] ?>"></i>
    </div>
    <div class="min-w-0">
      <div class="text-2xl font-bold text-white leading-tight"><?= htmlspecialchars((string)$kpi['value']) ?></div>
      <div class="text-xs font-semibold text-slate-400 mt-0.5"><?= $kpi['label'] ?></div>
      <div class="text-xs text-slate-600 mt-0.5"><?= $kpi['sub'] ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- SYSTEM ALERTS -->
<?php if (!empty($systemAlerts)): ?>
<div class="mb-6 space-y-2">
  <?php foreach ($systemAlerts as $alert): ?>
  <div class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm border
    <?= $alert['level'] === 'danger'  ? 'bg-red-900/20 text-red-300 border-red-800/50' : '' ?>
    <?= $alert['level'] === 'warning' ? 'bg-yellow-900/20 text-yellow-300 border-yellow-800/50' : '' ?>
    <?= $alert['level'] === 'info'    ? 'bg-blue-900/20 text-blue-300 border-blue-800/50' : '' ?>">
    <i data-lucide="<?= $alert['level'] === 'danger' ? 'alert-triangle' : 'info' ?>"
       style="width:15px;height:15px;shrink:0"></i>
    <?= htmlspecialchars($alert['message']) ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- CHARTS ROW -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">

  <!-- Inscriptions chart -->
  <div class="admin-card">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="font-semibold text-white text-sm">Inscriptions</h3>
        <p class="text-xs text-slate-500">30 derniers jours</p>
      </div>
      <i data-lucide="trending-up" style="width:16px;height:16px;color:#3b6ef8"></i>
    </div>
    <canvas id="chartRegistrations" height="120"></canvas>
  </div>

  <!-- Candidatures chart -->
  <div class="admin-card">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="font-semibold text-white text-sm">Candidatures</h3>
        <p class="text-xs text-slate-500">30 derniers jours</p>
      </div>
      <i data-lucide="file-plus" style="width:16px;height:16px;color:#10b981"></i>
    </div>
    <canvas id="chartApplications" height="120"></canvas>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">

  <!-- Score distribution -->
  <div class="admin-card">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="font-semibold text-white text-sm">Distribution des scores</h3>
        <p class="text-xs text-slate-500">Quiz complétés</p>
      </div>
      <i data-lucide="bar-chart-2" style="width:16px;height:16px;color:#8b5cf6"></i>
    </div>
    <canvas id="chartScores" height="160"></canvas>
  </div>

  <!-- Applications status donut -->
  <div class="admin-card">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h3 class="font-semibold text-white text-sm">Statuts candidatures</h3>
        <p class="text-xs text-slate-500">Répartition globale</p>
      </div>
      <i data-lucide="pie-chart" style="width:16px;height:16px;color:#f59e0b"></i>
    </div>
    <div class="flex items-center justify-center">
      <canvas id="chartStatus" height="160" style="max-width:160px"></canvas>
    </div>
  </div>

  <!-- Quick actions -->
  <div class="admin-card flex flex-col gap-2">
    <h3 class="font-semibold text-white text-sm mb-2">Actions rapides</h3>
    <a href="/admin/users" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-white/5 transition text-sm text-slate-300 border border-slate-700/50">
      <i data-lucide="user-plus" style="width:15px;height:15px;color:#3b6ef8"></i>
      Gérer les utilisateurs
    </a>
    <a href="/admin/content/pages/new" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-white/5 transition text-sm text-slate-300 border border-slate-700/50">
      <i data-lucide="file-plus-2" style="width:15px;height:15px;color:#10b981"></i>
      Nouvelle page CMS
    </a>
    <a href="/admin/quiz/questions" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-white/5 transition text-sm text-slate-300 border border-slate-700/50">
      <i data-lucide="circle-plus" style="width:15px;height:15px;color:#8b5cf6"></i>
      Ajouter une question
    </a>
    <a href="/admin/settings" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-white/5 transition text-sm text-slate-300 border border-slate-700/50">
      <i data-lucide="sliders-horizontal" style="width:15px;height:15px;color:#f59e0b"></i>
      Paramètres du site
    </a>
    <a href="/admin/audit" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-white/5 transition text-sm text-slate-300 border border-slate-700/50">
      <i data-lucide="shield-check" style="width:15px;height:15px;color:#6366f1"></i>
      Journaux d'audit
    </a>
  </div>
</div>

<!-- RECENT ACTIVITY -->
<div class="admin-card">
  <div class="flex items-center justify-between mb-4">
    <div>
      <h3 class="font-semibold text-white text-sm">Activité récente</h3>
      <p class="text-xs text-slate-500">10 dernières actions admin</p>
    </div>
    <a href="/admin/audit" class="text-xs text-brand-400 hover:text-brand-300 flex items-center gap-1">
      Voir tout <i data-lucide="arrow-right" style="width:11px;height:11px"></i>
    </a>
  </div>

  <div class="space-y-0">
    <?php if (empty($recentActivity)): ?>
    <div class="text-center py-8 text-slate-600 text-sm">Aucune activité récente</div>
    <?php else: ?>
    <?php foreach ($recentActivity as $log): ?>
    <div class="flex items-start gap-3 py-3 border-b border-slate-800/60 last:border-0">
      <div class="w-7 h-7 rounded-lg bg-surface-800 border border-slate-700 flex items-center justify-center shrink-0 mt-0.5">
        <i data-lucide="activity" style="width:12px;height:12px;color:#3b6ef8"></i>
      </div>
      <div class="flex-1 min-w-0">
        <div class="text-xs text-slate-300">
          <span class="font-semibold text-white"><?= htmlspecialchars($log['admin_name'] ?? 'Système') ?></span>
          — <code class="text-brand-400 font-mono text-xs"><?= htmlspecialchars($log['action']) ?></code>
          <?php if ($log['entity']): ?>
            sur <span class="text-slate-400"><?= htmlspecialchars($log['entity']) ?> #<?= $log['entity_id'] ?></span>
          <?php endif; ?>
        </div>
        <div class="text-xs text-slate-600 mt-0.5 flex items-center gap-2">
          <i data-lucide="clock" style="width:10px;height:10px"></i>
          <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
          <span>•</span>
          <?= htmlspecialchars($log['ip'] ?? '') ?>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<!-- Charts JS -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const chartData = <?= json_encode($charts) ?>;
  const gridColor = 'rgba(255,255,255,.05)';
  const textColor = '#64748b';

  Chart.defaults.color = textColor;
  Chart.defaults.borderColor = gridColor;
  Chart.defaults.font.family = 'DM Sans';

  // ── Registrations line chart ──────────────────────────
  const regDays = chartData.registrations.map(r => r.day);
  const regCounts = chartData.registrations.map(r => parseInt(r.count));
  new Chart(document.getElementById('chartRegistrations'), {
    type: 'line',
    data: {
      labels: regDays,
      datasets: [{
        data: regCounts,
        borderColor: '#3b6ef8',
        backgroundColor: 'rgba(59,110,248,.08)',
        fill: true,
        tension: 0.4,
        pointRadius: 0,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { maxTicksLimit: 6, font: { size: 10 } } },
        y: { grid: { color: gridColor }, ticks: { font: { size: 10 } } }
      }
    }
  });

  // ── Applications line chart ────────────────────────────
  const appDays   = chartData.applications.map(r => r.day);
  const appCounts = chartData.applications.map(r => parseInt(r.count));
  new Chart(document.getElementById('chartApplications'), {
    type: 'line',
    data: {
      labels: appDays,
      datasets: [{
        data: appCounts,
        borderColor: '#10b981',
        backgroundColor: 'rgba(16,185,129,.08)',
        fill: true,
        tension: 0.4,
        pointRadius: 0,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { maxTicksLimit: 6, font: { size: 10 } } },
        y: { grid: { color: gridColor }, ticks: { font: { size: 10 } } }
      }
    }
  });

  // ── Score distribution bar ─────────────────────────────
  new Chart(document.getElementById('chartScores'), {
    type: 'bar',
    data: {
      labels: chartData.scoreDistrib.map(r => r.range + '%'),
      datasets: [{
        data: chartData.scoreDistrib.map(r => parseInt(r.count)),
        backgroundColor: ['#ef4444','#f59e0b','#3b6ef8','#10b981'],
        borderRadius: 6, borderSkipped: false,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
        y: { grid: { color: gridColor }, ticks: { font: { size: 10 } } }
      }
    }
  });

  // ── Status donut ──────────────────────────────────────
  const statusColors = { pending:'#f59e0b', reviewing:'#3b6ef8', shortlisted:'#10b981', rejected:'#ef4444', hired:'#8b5cf6' };
  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: chartData.appStatus.map(r => r.status),
      datasets: [{
        data: chartData.appStatus.map(r => parseInt(r.count)),
        backgroundColor: chartData.appStatus.map(r => statusColors[r.status] ?? '#64748b'),
        borderWidth: 2, borderColor: '#1e293b',
      }]
    },
    options: {
      responsive: true, cutout: '68%',
      plugins: { legend: { display: false } }
    }
  });
});
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
