<?php
$pageTitle   = 'Audit & Logs';
$currentPage = 'audit';
$breadcrumbs = [['label' => 'Audit & Logs', 'url' => '/admin/audit']];
ob_start();
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">Audit & Journaux</h1>
    <p class="text-sm text-slate-500 mt-0.5">
      <?= number_format($logs['total']) ?> entrée<?= $logs['total'] > 1 ? 's' : '' ?> trouvée<?= $logs['total'] > 1 ? 's' : '' ?>
    </p>
  </div>
  <div class="flex gap-2">
    <a href="/admin/audit/export?<?= http_build_query($filters) ?>" class="btn btn-secondary btn-sm">
      <i data-lucide="download" style="width:13px;height:13px"></i> Exporter CSV
    </a>
    <button onclick="openPurgeModal()" class="btn btn-danger btn-sm">
      <i data-lucide="trash-2" style="width:13px;height:13px"></i> Purger
    </button>
  </div>
</div>

<!-- FILTERS -->
<form method="GET" class="admin-card mb-4">
  <div class="flex flex-wrap gap-3 items-end">
    <div>
      <label class="form-label">Action</label>
      <input type="text" name="action" value="<?= htmlspecialchars($filters['action']) ?>"
        placeholder="ex: user.delete" class="form-input py-2 text-sm" style="width:170px">
    </div>
    <div>
      <label class="form-label">Entité</label>
      <select name="entity" class="form-input py-2 text-sm" style="width:150px">
        <option value="">Toutes</option>
        <?php foreach ($entities as $e): ?>
        <option value="<?= htmlspecialchars($e['entity']) ?>"
          <?= $filters['entity'] === $e['entity'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($e['entity']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">Du</label>
      <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>"
        class="form-input py-2 text-sm" style="width:140px">
    </div>
    <div>
      <label class="form-label">Au</label>
      <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>"
        class="form-input py-2 text-sm" style="width:140px">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">
      <i data-lucide="filter" style="width:13px;height:13px"></i> Filtrer
    </button>
    <a href="/admin/audit" class="btn btn-secondary btn-sm">
      <i data-lucide="x" style="width:13px;height:13px"></i> Réinitialiser
    </a>
  </div>
</form>

<!-- TABLE -->
<div class="admin-card p-0 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:48px">#</th>
          <th>Admin</th>
          <th>Action</th>
          <th>Entité</th>
          <th>IP</th>
          <th>Date</th>
          <th style="width:60px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs['data'])): ?>
        <tr><td colspan="7" class="text-center py-12 text-slate-500">
          <i data-lucide="inbox" style="width:28px;height:28px;margin:0 auto 8px;display:block;opacity:.4"></i>
          Aucune entrée trouvée
        </td></tr>
        <?php else: ?>
        <?php foreach ($logs['data'] as $log): ?>
        <?php
        $actionParts = explode('.', $log['action']);
        $actionColor = match($actionParts[1] ?? '') {
          'delete', 'purge'  => 'badge-red',
          'create', 'login'  => 'badge-green',
          'update', 'edit'   => 'badge-blue',
          'suspend', 'ban'   => 'badge-yellow',
          default            => 'badge-gray',
        };
        $actionIcon = match($actionParts[1] ?? '') {
          'delete', 'purge'  => 'trash-2',
          'create'           => 'plus-circle',
          'login'            => 'log-in',
          'logout'           => 'log-out',
          'update', 'edit'   => 'pencil',
          'suspend'          => 'ban',
          default            => 'activity',
        };
        ?>
        <tr>
          <td class="text-xs text-slate-600 font-mono"><?= $log['id'] ?></td>
          <td>
            <div class="flex items-center gap-2">
              <div class="w-6 h-6 rounded-full bg-brand-900 flex items-center justify-center text-xs font-bold text-brand-300 shrink-0">
                <?= strtoupper(substr($log['admin_name'] ?? 'S', 0, 1)) ?>
              </div>
              <div>
                <div class="text-xs font-medium text-slate-200"><?= htmlspecialchars($log['admin_name'] ?? 'Système') ?></div>
                <?php if ($log['admin_email']): ?>
                <div class="text-xs text-slate-600"><?= htmlspecialchars($log['admin_email']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </td>
          <td>
            <span class="badge <?= $actionColor ?>">
              <i data-lucide="<?= $actionIcon ?>" style="width:10px;height:10px"></i>
              <?= htmlspecialchars($log['action']) ?>
            </span>
          </td>
          <td>
            <?php if ($log['entity']): ?>
            <span class="text-xs text-slate-400">
              <?= htmlspecialchars($log['entity']) ?>
              <?php if ($log['entity_id']): ?>
              <span class="text-slate-600">#<?= $log['entity_id'] ?></span>
              <?php endif; ?>
            </span>
            <?php else: ?>
            <span class="text-slate-700">—</span>
            <?php endif; ?>
          </td>
          <td class="font-mono text-xs text-slate-500"><?= htmlspecialchars($log['ip'] ?? '—') ?></td>
          <td class="text-xs text-slate-500 whitespace-nowrap">
            <?= date('d/m/Y', strtotime($log['created_at'])) ?><br>
            <span class="text-slate-600"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
          </td>
          <td>
            <?php if (!empty($log['old_values']) || !empty($log['new_values'])): ?>
            <button onclick="showDiff(<?= htmlspecialchars(json_encode($log), ENT_QUOTES) ?>)"
              class="btn btn-icon btn-secondary btn-sm" title="Détails">
              <i data-lucide="eye" style="width:12px;height:12px"></i>
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($logs['last_page'] > 1): ?>
  <div class="flex items-center justify-between px-4 py-3 border-t border-slate-800">
    <span class="text-xs text-slate-500">
      Page <?= $logs['current_page'] ?> / <?= $logs['last_page'] ?>
    </span>
    <div class="flex gap-1">
      <?php for ($p = max(1, $logs['current_page']-2); $p <= min($logs['last_page'], $logs['current_page']+2); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
        class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-medium
               <?= $p === $logs['current_page'] ? 'bg-brand-500 text-white' : 'bg-surface-800 text-slate-400 hover:bg-slate-700' ?>">
        <?= $p ?>
      </a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- DIFF MODAL -->
<div id="diffModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
     style="background:rgba(0,0,0,.7)">
  <div class="admin-card w-full max-w-2xl max-h-[80vh] overflow-y-auto">
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-semibold text-white flex items-center gap-2">
        <i data-lucide="git-diff" style="width:15px;height:15px;color:#3b6ef8"></i>
        Détail de l'action
      </h3>
      <button onclick="document.getElementById('diffModal').classList.add('hidden')"
        class="btn btn-icon btn-secondary btn-sm">
        <i data-lucide="x" style="width:14px;height:14px"></i>
      </button>
    </div>
    <div id="diffContent"></div>
  </div>
</div>

<!-- PURGE MODAL -->
<div id="purgeModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
     style="background:rgba(0,0,0,.7)">
  <div class="admin-card w-full max-w-md">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-10 h-10 rounded-xl bg-red-900/40 border border-red-800 flex items-center justify-center">
        <i data-lucide="alert-triangle" style="width:18px;height:18px;color:#f87171"></i>
      </div>
      <div>
        <h3 class="font-semibold text-white">Purger les journaux</h3>
        <p class="text-xs text-slate-400">Suppression définitive des anciennes entrées</p>
      </div>
    </div>
    <div class="mb-4">
      <label class="form-label">Supprimer les entrées plus anciennes que</label>
      <div class="flex items-center gap-2">
        <input type="number" id="purgeDays" value="90" min="7" max="365"
          class="form-input py-2 text-sm" style="width:100px">
        <span class="text-sm text-slate-400">jours</span>
      </div>
    </div>
    <div class="flex justify-end gap-2">
      <button onclick="document.getElementById('purgeModal').classList.add('hidden')"
        class="btn btn-secondary btn-sm">Annuler</button>
      <button onclick="executePurge()" class="btn btn-danger btn-sm">
        <i data-lucide="trash-2" style="width:13px;height:13px"></i> Purger
      </button>
    </div>
  </div>
</div>

<script>
function showDiff(log) {
  const modal = document.getElementById('diffModal');
  const content = document.getElementById('diffContent');
  let html = `<div class="space-y-4">
    <div class="flex gap-4 text-xs font-mono text-slate-400 bg-surface-800 px-3 py-2 rounded-lg">
      <span><b class="text-slate-200">Action:</b> ${log.action}</span>
      <span><b class="text-slate-200">IP:</b> ${log.ip || '—'}</span>
      <span><b class="text-slate-200">Date:</b> ${log.created_at}</span>
    </div>`;

  if (log.old_values) {
    html += `<div>
      <div class="text-xs font-semibold text-red-400 mb-2 flex items-center gap-1">
        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        Avant
      </div>
      <pre class="text-xs bg-red-900/15 border border-red-900/40 text-red-300 p-3 rounded-lg overflow-x-auto">${JSON.stringify(JSON.parse(log.old_values || '{}'), null, 2)}</pre>
    </div>`;
  }
  if (log.new_values) {
    html += `<div>
      <div class="text-xs font-semibold text-green-400 mb-2 flex items-center gap-1">
        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
        Après
      </div>
      <pre class="text-xs bg-green-900/15 border border-green-900/40 text-green-300 p-3 rounded-lg overflow-x-auto">${JSON.stringify(JSON.parse(log.new_values || '{}'), null, 2)}</pre>
    </div>`;
  }
  html += '</div>';
  content.innerHTML = html;
  modal.classList.remove('hidden');
}

function openPurgeModal() {
  document.getElementById('purgeModal').classList.remove('hidden');
}

function executePurge() {
  const days = parseInt(document.getElementById('purgeDays').value);
  AjaxForm.postJson('/admin/audit/purge', { days, _csrf: CSRF_TOKEN })
    .then(r => {
      document.getElementById('purgeModal').classList.add('hidden');
      showToast(r.message, 'success');
      setTimeout(() => location.reload(), 1000);
    })
    .catch(e => showToast(e.message, 'error'));
}
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
