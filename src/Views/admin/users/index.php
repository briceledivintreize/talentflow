<?php
$pageTitle   = 'Utilisateurs';
$currentPage = 'users';
$breadcrumbs = [['label' => 'Utilisateurs', 'url' => '/admin/users']];
ob_start();
?>

<!-- HEADER -->
<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">Utilisateurs</h1>
    <p class="text-sm text-slate-500 mt-0.5">
      <?= number_format($users['total']) ?> utilisateur<?= $users['total'] > 1 ? 's' : '' ?> au total
    </p>
  </div>
  <div class="flex items-center gap-2">
    <a href="/admin/users/export" class="btn btn-secondary btn-sm">
      <i data-lucide="download" style="width:13px;height:13px"></i>
      Exporter CSV
    </a>
  </div>
</div>

<!-- FILTERS -->
<form method="GET" class="admin-card mb-4">
  <div class="flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[180px]">
      <label class="form-label">Recherche</label>
      <div class="relative">
        <i data-lucide="search" style="width:13px;height:13px;position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#475569"></i>
        <input type="text" name="q" placeholder="Nom, email…" value="<?= htmlspecialchars($filters['search']) ?>"
          class="form-input pl-8 py-2 text-sm">
      </div>
    </div>
    <div>
      <label class="form-label">Rôle</label>
      <select name="role" class="form-input py-2 text-sm" style="min-width:130px">
        <option value="">Tous</option>
        <option value="candidate"  <?= $filters['role']==='candidate'  ?'selected':'' ?>>Candidat</option>
        <option value="recruiter"  <?= $filters['role']==='recruiter'  ?'selected':'' ?>>Recruteur</option>
      </select>
    </div>
    <div>
      <label class="form-label">Statut</label>
      <select name="status" class="form-input py-2 text-sm" style="min-width:130px">
        <option value="">Tous</option>
        <option value="active"    <?= $filters['status']==='active'    ?'selected':'' ?>>Actif</option>
        <option value="suspended" <?= $filters['status']==='suspended' ?'selected':'' ?>>Suspendu</option>
        <option value="pending"   <?= $filters['status']==='pending'   ?'selected':'' ?>>En attente</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">
      <i data-lucide="filter" style="width:13px;height:13px"></i> Filtrer
    </button>
    <a href="/admin/users" class="btn btn-secondary btn-sm">
      <i data-lucide="x" style="width:13px;height:13px"></i> Réinitialiser
    </a>
  </div>
</form>

<!-- BULK ACTIONS -->
<div id="bulkBar" class="hidden flex items-center gap-3 mb-3 p-3 rounded-xl bg-brand-500/10 border border-brand-500/30 text-sm text-brand-300">
  <i data-lucide="check-square" style="width:15px;height:15px"></i>
  <span id="bulkCount">0</span> sélectionné(s)
  <div class="flex gap-2 ml-auto">
    <button onclick="bulkAction('activate')" class="btn btn-sm" style="background:#166534;color:#4ade80;border:1px solid #15803d">
      <i data-lucide="check" style="width:12px;height:12px"></i> Activer
    </button>
    <button onclick="bulkAction('suspend')" class="btn btn-sm" style="background:#713f12;color:#fbbf24;border:1px solid #92400e">
      <i data-lucide="ban" style="width:12px;height:12px"></i> Suspendre
    </button>
    <button onclick="bulkAction('delete')" class="btn btn-danger btn-sm">
      <i data-lucide="trash-2" style="width:12px;height:12px"></i> Supprimer
    </button>
  </div>
</div>

<!-- TABLE -->
<div class="admin-card p-0 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:40px">
            <input type="checkbox" id="selectAll" class="rounded" onchange="toggleAll(this)">
          </th>
          <th>Utilisateur</th>
          <th>Rôle</th>
          <th>Statut</th>
          <th>Inscription</th>
          <th>Candidatures</th>
          <th style="width:120px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users['data'])): ?>
        <tr><td colspan="7" class="text-center py-12 text-slate-500">
          <i data-lucide="inbox" style="width:28px;height:28px;margin:0 auto 8px;display:block;opacity:.4"></i>
          Aucun utilisateur trouvé
        </td></tr>
        <?php else: ?>
        <?php foreach ($users['data'] as $user): ?>
        <tr data-id="<?= $user['id'] ?>">
          <td>
            <input type="checkbox" class="row-check rounded" value="<?= $user['id'] ?>"
              onchange="updateBulkBar()">
          </td>
          <td>
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-full bg-brand-900 flex items-center justify-center text-xs font-bold text-brand-300 shrink-0">
                <?= strtoupper(substr($user['first_name'], 0, 1)) ?>
              </div>
              <div>
                <div class="font-medium text-white text-sm">
                  <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
                </div>
                <div class="text-xs text-slate-500"><?= htmlspecialchars($user['email']) ?></div>
              </div>
            </div>
          </td>
          <td>
            <span class="badge <?= $user['role']==='recruiter' ? 'badge-blue' : 'badge-gray' ?>">
              <i data-lucide="<?= $user['role']==='recruiter' ? 'building-2' : 'user' ?>" style="width:10px;height:10px"></i>
              <?= $user['role']==='recruiter' ? 'Recruteur' : 'Candidat' ?>
            </span>
          </td>
          <td>
            <?php
            $badge = match($user['status']) {
              'active'    => ['badge-green',  'check-circle', 'Actif'],
              'suspended' => ['badge-red',    'ban',          'Suspendu'],
              'pending'   => ['badge-yellow', 'clock',        'En attente'],
              default     => ['badge-gray',   'circle',       $user['status']],
            };
            ?>
            <span class="badge <?= $badge[0] ?>">
              <i data-lucide="<?= $badge[1] ?>" style="width:10px;height:10px"></i>
              <?= $badge[2] ?>
            </span>
          </td>
          <td class="text-xs text-slate-500"><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
          <td>
            <?php
            $appCount = (int) $this->db->fetchColumn("SELECT COUNT(*) FROM applications WHERE candidate_id=?", [$user['id']]);
            ?>
            <span class="text-sm font-medium text-slate-300"><?= $appCount ?></span>
          </td>
          <td>
            <div class="flex items-center gap-1">
              <a href="/admin/users/<?= $user['id'] ?>" class="btn btn-icon btn-secondary btn-sm" title="Voir">
                <i data-lucide="eye" style="width:13px;height:13px"></i>
              </a>
              <a href="/admin/users/<?= $user['id'] ?>/edit" class="btn btn-icon btn-secondary btn-sm" title="Modifier">
                <i data-lucide="pencil" style="width:13px;height:13px"></i>
              </a>
              <button onclick="deleteUser(<?= $user['id'] ?>)" class="btn btn-icon btn-danger btn-sm" title="Supprimer">
                <i data-lucide="trash-2" style="width:13px;height:13px"></i>
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($users['last_page'] > 1): ?>
  <div class="flex items-center justify-between px-4 py-3 border-t border-slate-800">
    <span class="text-xs text-slate-500">
      Page <?= $users['current_page'] ?> sur <?= $users['last_page'] ?>
      (<?= number_format($users['total']) ?> résultats)
    </span>
    <div class="flex gap-1">
      <?php for ($p = max(1, $users['current_page'] - 2); $p <= min($users['last_page'], $users['current_page'] + 2); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"
        class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-medium transition
               <?= $p === $users['current_page'] ? 'bg-brand-500 text-white' : 'bg-surface-800 text-slate-400 hover:bg-slate-700' ?>">
        <?= $p ?>
      </a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function toggleAll(cb) {
  document.querySelectorAll('.row-check').forEach(c => c.checked = cb.checked);
  updateBulkBar();
}
function updateBulkBar() {
  const checked = document.querySelectorAll('.row-check:checked');
  const bar = document.getElementById('bulkBar');
  document.getElementById('bulkCount').textContent = checked.length;
  bar.classList.toggle('hidden', checked.length === 0);
}
function bulkAction(action) {
  const ids = [...document.querySelectorAll('.row-check:checked')].map(c => c.value);
  if (!ids.length) return;
  if (action === 'delete' && !confirm(`Supprimer ${ids.length} utilisateur(s) ? Cette action est irréversible.`)) return;
  AjaxForm.postJson('/admin/users/bulk', { action, ids, _csrf: CSRF_TOKEN })
    .then(r => { showToast(r.message, 'success'); setTimeout(() => location.reload(), 800); })
    .catch(e => showToast(e.message, 'error'));
}
function deleteUser(id) {
  if (!confirm('Supprimer cet utilisateur ? Cette action est irréversible.')) return;
  AjaxForm.postJson('/admin/users/' + id + '/delete', { _csrf: CSRF_TOKEN })
    .then(r => { showToast(r.message, 'success'); document.querySelector(`tr[data-id="${id}"]`)?.remove(); })
    .catch(e => showToast(e.message, 'error'));
}
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
