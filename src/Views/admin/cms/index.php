<?php
$pageTitle   = 'Contenu / CMS';
$currentPage = 'content';
$breadcrumbs = [['label' => 'Contenu / CMS', 'url' => '/admin/content/pages']];
ob_start();
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">Contenu / CMS</h1>
    <p class="text-sm text-slate-500 mt-0.5"><?= number_format($pages['total']) ?> page(s)</p>
  </div>
  <div class="flex gap-2">
    <a href="/admin/content/media" class="btn btn-secondary btn-sm">
      <i data-lucide="image" style="width:13px;height:13px"></i> Médiathèque
    </a>
    <a href="/admin/content/pages/new" class="btn btn-primary btn-sm">
      <i data-lucide="plus" style="width:13px;height:13px"></i> Nouvelle page
    </a>
  </div>
</div>

<!-- Filters -->
<form method="GET" class="admin-card mb-4">
  <div class="flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[180px]">
      <label class="form-label">Recherche</label>
      <div class="relative">
        <i data-lucide="search" style="width:13px;height:13px;position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#475569"></i>
        <input type="text" name="q" value="<?= htmlspecialchars($filters['search']) ?>"
          placeholder="Titre, slug…" class="form-input pl-8 py-2 text-sm">
      </div>
    </div>
    <div>
      <label class="form-label">Statut</label>
      <select name="status" class="form-input py-2 text-sm" style="min-width:130px">
        <option value="">Tous</option>
        <option value="draft"     <?= $filters['status']==='draft'     ?'selected':'' ?>>Brouillon</option>
        <option value="published" <?= $filters['status']==='published' ?'selected':'' ?>>Publié</option>
        <option value="archived"  <?= $filters['status']==='archived'  ?'selected':'' ?>>Archivé</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">
      <i data-lucide="filter" style="width:13px;height:13px"></i> Filtrer
    </button>
    <a href="/admin/content/pages" class="btn btn-secondary btn-sm">
      <i data-lucide="x" style="width:13px;height:13px"></i> Réinitialiser
    </a>
  </div>
</form>

<!-- Table -->
<div class="admin-card p-0 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Titre</th>
          <th>Slug</th>
          <th>Statut</th>
          <th>Version</th>
          <th>Auteur</th>
          <th>Dernière modif.</th>
          <th style="width:100px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pages['data'])): ?>
        <tr><td colspan="7" class="text-center py-12 text-slate-500">
          <i data-lucide="file-x" style="width:28px;height:28px;margin:0 auto 8px;display:block;opacity:.4"></i>
          Aucune page trouvée
        </td></tr>
        <?php else: ?>
        <?php foreach ($pages['data'] as $p): ?>
        <tr>
          <td>
            <div class="font-medium text-white text-sm"><?= htmlspecialchars($p['title']) ?></div>
          </td>
          <td>
            <code class="text-xs font-mono text-slate-400 bg-slate-800 px-2 py-0.5 rounded">
              /<?= htmlspecialchars($p['slug']) ?>
            </code>
          </td>
          <td>
            <?php
            $badge = match($p['status']) {
              'published' => ['badge-green',  'check-circle', 'Publié'],
              'draft'     => ['badge-yellow', 'clock',        'Brouillon'],
              'archived'  => ['badge-gray',   'archive',      'Archivé'],
              default     => ['badge-gray',   'circle',       $p['status']],
            };
            ?>
            <span class="badge <?= $badge[0] ?>">
              <i data-lucide="<?= $badge[1] ?>" style="width:10px;height:10px"></i>
              <?= $badge[2] ?>
            </span>
          </td>
          <td><span class="text-xs text-slate-500 font-mono">v<?= $p['version'] ?></span></td>
          <td class="text-xs text-slate-400"><?= htmlspecialchars($p['author_name'] ?? '—') ?></td>
          <td class="text-xs text-slate-500 whitespace-nowrap">
            <?= date('d/m/Y H:i', strtotime($p['updated_at'])) ?>
          </td>
          <td>
            <div class="flex items-center gap-1">
              <?php if ($p['status'] === 'published'): ?>
              <a href="/<?= $p['slug'] ?>" target="_blank"
                class="btn btn-icon btn-secondary btn-sm" title="Voir">
                <i data-lucide="external-link" style="width:12px;height:12px"></i>
              </a>
              <?php endif; ?>
              <a href="/admin/content/pages/<?= $p['id'] ?>/edit"
                class="btn btn-icon btn-secondary btn-sm" title="Modifier">
                <i data-lucide="pencil" style="width:12px;height:12px"></i>
              </a>
              <button onclick="deletePage(<?= $p['id'] ?>, '<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>')"
                class="btn btn-icon btn-danger btn-sm" title="Supprimer">
                <i data-lucide="trash-2" style="width:12px;height:12px"></i>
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
  <?php if ($pages['last_page'] > 1): ?>
  <div class="flex items-center justify-between px-4 py-3 border-t border-slate-800">
    <span class="text-xs text-slate-500">Page <?= $pages['current_page'] ?> / <?= $pages['last_page'] ?></span>
    <div class="flex gap-1">
      <?php for ($p = max(1, $pages['current_page']-2); $p <= min($pages['last_page'], $pages['current_page']+2); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>"
        class="w-8 h-8 flex items-center justify-center rounded-lg text-xs font-medium
               <?= $p===$pages['current_page'] ? 'bg-brand-500 text-white' : 'bg-surface-800 text-slate-400 hover:bg-slate-700' ?>">
        <?= $p ?>
      </a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function deletePage(id, title) {
  if (!confirm(`Supprimer la page "${title}" ? Cette action est irréversible.`)) return;
  AjaxForm.postJson('/admin/content/pages/' + id + '/delete', { _csrf: CSRF_TOKEN })
    .then(r => { showToast(r.message, 'success'); setTimeout(() => location.reload(), 800); })
    .catch(e => showToast(e.message, 'error'));
}
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
