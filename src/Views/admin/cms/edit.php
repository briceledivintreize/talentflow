<?php
$pageTitle   = $page ? 'Modifier la page' : 'Nouvelle page';
$currentPage = 'content';
$breadcrumbs = [
  ['label' => 'Contenu / CMS', 'url' => '/admin/content/pages'],
  ['label' => $page ? htmlspecialchars($page['title']) : 'Nouvelle page', 'url' => '#'],
];
ob_start();
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">
      <?= $page ? 'Modifier : ' . htmlspecialchars($page['title']) : 'Nouvelle page' ?>
    </h1>
    <?php if ($page): ?>
    <div class="flex items-center gap-3 mt-1">
      <span class="badge <?= $page['status']==='published' ? 'badge-green' : ($page['status']==='draft' ? 'badge-yellow' : 'badge-gray') ?>">
        <?= htmlspecialchars($page['status']) ?>
      </span>
      <span class="text-xs text-slate-500">v<?= $page['version'] ?></span>
      <a href="/<?= $page['slug'] ?>" target="_blank"
        class="text-xs text-brand-400 hover:text-brand-300 flex items-center gap-1">
        <i data-lucide="external-link" style="width:11px;height:11px"></i>
        Aperçu
      </a>
    </div>
    <?php endif; ?>
  </div>
  <a href="/admin/content/pages" class="btn btn-secondary btn-sm">
    <i data-lucide="arrow-left" style="width:13px;height:13px"></i> Retour
  </a>
</div>

<form method="POST"
  action="<?= $page ? "/admin/content/pages/{$page['id']}" : '/admin/content/pages' ?>"
  id="pageForm">
  <input type="hidden" name="_csrf" value="<?= \App\Core\Auth::csrfToken() ?>">

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- Editor - main -->
    <div class="lg:col-span-2 space-y-4">

      <!-- Title -->
      <div class="admin-card">
        <label class="form-label" for="title">Titre de la page *</label>
        <input type="text" name="title" id="title" required
          value="<?= htmlspecialchars($page['title'] ?? '') ?>"
          placeholder="Ex : À propos de TalentFlow"
          class="form-input text-lg font-semibold">
      </div>

      <!-- Content WYSIWYG -->
      <div class="admin-card">
        <label class="form-label mb-3">Contenu</label>
        <textarea name="content" id="editor"><?= htmlspecialchars($page['content'] ?? '') ?></textarea>
      </div>
    </div>

    <!-- Sidebar -->
    <div class="space-y-4">

      <!-- Publish box -->
      <div class="admin-card">
        <h3 class="font-semibold text-white text-sm mb-4 flex items-center gap-2">
          <i data-lucide="send" style="width:14px;height:14px;color:#3b6ef8"></i>
          Publication
        </h3>

        <div class="mb-4">
          <label class="form-label">Statut</label>
          <select name="status" class="form-input py-2 text-sm">
            <option value="draft"     <?= ($page['status']??'draft')==='draft'     ?'selected':'' ?>>Brouillon</option>
            <option value="published" <?= ($page['status']??'')==='published' ?'selected':'' ?>>Publié</option>
            <option value="archived"  <?= ($page['status']??'')==='archived'  ?'selected':'' ?>>Archivé</option>
          </select>
        </div>

        <?php if ($page): ?>
        <div class="text-xs text-slate-500 space-y-1.5 mb-4 pt-3 border-t border-slate-700">
          <div class="flex justify-between">
            <span>Auteur</span>
            <span class="text-slate-300"><?= htmlspecialchars($page['author_name'] ?? '—') ?></span>
          </div>
          <div class="flex justify-between">
            <span>Créé le</span>
            <span class="text-slate-300"><?= date('d/m/Y', strtotime($page['created_at'])) ?></span>
          </div>
          <div class="flex justify-between">
            <span>Modifié le</span>
            <span class="text-slate-300"><?= date('d/m/Y H:i', strtotime($page['updated_at'])) ?></span>
          </div>
        </div>
        <?php endif; ?>

        <div class="flex gap-2">
          <button type="button" onclick="saveDraft()" class="btn btn-secondary btn-sm flex-1">
            <i data-lucide="save" style="width:13px;height:13px"></i> Brouillon
          </button>
          <button type="submit" class="btn btn-primary btn-sm flex-1">
            <i data-lucide="check" style="width:13px;height:13px"></i> Enregistrer
          </button>
        </div>
      </div>

      <!-- SEO -->
      <div class="admin-card">
        <h3 class="font-semibold text-white text-sm mb-4 flex items-center gap-2">
          <i data-lucide="search" style="width:14px;height:14px;color:#10b981"></i>
          SEO
        </h3>
        <div class="space-y-3">
          <div>
            <label class="form-label">Meta titre</label>
            <input type="text" name="meta_title"
              value="<?= htmlspecialchars($page['meta_title'] ?? '') ?>"
              maxlength="60" class="form-input text-sm"
              placeholder="60 caractères max">
          </div>
          <div>
            <label class="form-label">Meta description</label>
            <textarea name="meta_desc" rows="3" maxlength="160"
              class="form-input text-sm resize-none"
              placeholder="160 caractères max"><?= htmlspecialchars($page['meta_desc'] ?? '') ?></textarea>
          </div>
          <!-- Preview -->
          <div class="p-3 rounded-lg bg-surface-900 border border-slate-700/50 text-xs mt-1">
            <div class="text-blue-400 truncate font-medium" id="seoTitle">
              <?= htmlspecialchars($page['meta_title'] ?? $page['title'] ?? 'Titre de la page') ?>
            </div>
            <div class="text-green-600 text-xs truncate">talentflow.io/<?= htmlspecialchars($page['slug'] ?? 'slug-url') ?></div>
            <div class="text-slate-500 mt-0.5 line-clamp-2" id="seoDesc">
              <?= htmlspecialchars($page['meta_desc'] ?? 'Description de la page…') ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Versions -->
      <?php if (!empty($versions)): ?>
      <div class="admin-card">
        <h3 class="font-semibold text-white text-sm mb-3 flex items-center gap-2">
          <i data-lucide="history" style="width:14px;height:14px;color:#f59e0b"></i>
          Historique (<?= count($versions) ?>)
        </h3>
        <div class="space-y-1.5 max-h-40 overflow-y-auto">
          <?php foreach ($versions as $v): ?>
          <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-800 last:border-0">
            <div class="text-slate-400">
              <span class="font-mono text-slate-300">v<?= $v['version'] ?></span>
              — <?= htmlspecialchars($v['saved_by_name'] ?? 'Auto') ?>
            </div>
            <span class="text-slate-600"><?= date('d/m H:i', strtotime($v['saved_at'])) ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</form>

<!-- TinyMCE -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
  selector: '#editor',
  height: 440,
  skin: 'oxide-dark',
  content_css: 'dark',
  menubar: 'file edit view insert format tools',
  toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image | code fullscreen',
  plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table code help wordcount',
  branding: false,
  promotion: false,
  setup(editor) {
    editor.on('change', () => editor.save());
  }
});

// SEO preview live
document.getElementById('title').addEventListener('input', function() {
  document.getElementById('seoTitle').textContent = this.value || 'Titre de la page';
});
document.querySelector('[name="meta_desc"]')?.addEventListener('input', function() {
  document.getElementById('seoDesc').textContent = this.value || 'Description de la page…';
});

function saveDraft() {
  document.querySelector('[name="status"]').value = 'draft';
  document.getElementById('pageForm').submit();
}
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
