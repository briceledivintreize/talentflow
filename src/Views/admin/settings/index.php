<?php
$pageTitle   = 'Paramètres';
$currentPage = 'settings';
$breadcrumbs = [['label' => 'Paramètres', 'url' => '/admin/settings']];
ob_start();

$groups = [
  'general'  => ['label' => 'Général',    'icon' => 'globe'],
  'email'    => ['label' => 'Email',       'icon' => 'mail'],
  'security' => ['label' => 'Sécurité',   'icon' => 'shield'],
  'seo'      => ['label' => 'SEO',         'icon' => 'search'],
  'audit'    => ['label' => 'Audit',       'icon' => 'database'],
];
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">Paramètres</h1>
    <p class="text-sm text-slate-500 mt-0.5">Configuration globale de la plateforme</p>
  </div>
  <div class="flex gap-2">
    <a href="/admin/settings/roles" class="btn btn-secondary btn-sm">
      <i data-lucide="shield-check" style="width:13px;height:13px"></i> Rôles & Permissions
    </a>
    <a href="/admin/settings/email-templates" class="btn btn-secondary btn-sm">
      <i data-lucide="mail" style="width:13px;height:13px"></i> Templates Email
    </a>
  </div>
</div>

<div class="flex gap-6">

  <!-- Sidebar tabs -->
  <div class="shrink-0 w-48 space-y-1">
    <?php foreach ($groups as $key => $info): ?>
    <a href="?group=<?= $key ?>"
      class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all
             <?= $group === $key ? 'bg-brand-500/15 text-brand-300' : 'text-slate-400 hover:bg-white/5 hover:text-slate-200' ?>">
      <i data-lucide="<?= $info['icon'] ?>" style="width:15px;height:15px"></i>
      <?= $info['label'] ?>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Settings form -->
  <div class="flex-1">
    <form method="POST" action="/admin/settings" id="settingsForm">
      <input type="hidden" name="_csrf" value="<?= \App\Core\Auth::csrfToken() ?>">
      <input type="hidden" name="group" value="<?= htmlspecialchars($group) ?>">

      <div class="admin-card">
        <h2 class="font-semibold text-white mb-5 flex items-center gap-2">
          <i data-lucide="<?= $groups[$group]['icon'] ?? 'settings' ?>" style="width:16px;height:16px;color:#3b6ef8"></i>
          <?= $groups[$group]['label'] ?? 'Paramètres' ?>
        </h2>

        <div class="space-y-5">
          <?php foreach ($settings as $key => $setting): ?>
          <div>
            <label class="form-label" for="<?= $key ?>">
              <?= htmlspecialchars($setting['label'] ?? $key) ?>
            </label>

            <?php if ($setting['type'] === 'boolean'): ?>
              <label class="flex items-center gap-3 cursor-pointer">
                <div class="relative">
                  <input type="hidden" name="<?= $key ?>" value="0">
                  <input type="checkbox" name="<?= $key ?>" id="<?= $key ?>"
                    value="1" <?= $setting['value'] === '1' ? 'checked' : '' ?>
                    class="sr-only peer">
                  <div class="w-10 h-6 bg-slate-700 peer-checked:bg-brand-500 rounded-full transition-colors"></div>
                  <div class="absolute top-1 left-1 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></div>
                </div>
                <span class="text-sm text-slate-300">
                  <?= $setting['value'] === '1' ? 'Activé' : 'Désactivé' ?>
                </span>
              </label>

            <?php elseif ($setting['type'] === 'text'): ?>
              <textarea name="<?= $key ?>" id="<?= $key ?>" rows="4"
                class="form-input"><?= htmlspecialchars($setting['value']) ?></textarea>

            <?php else: ?>
              <input type="<?= $setting['type'] === 'integer' ? 'number' : 'text' ?>"
                name="<?= $key ?>" id="<?= $key ?>"
                value="<?= htmlspecialchars($setting['value']) ?>"
                class="form-input"
                <?= ($key === 'smtp_pass') ? 'type="password"' : '' ?>>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="flex justify-end mt-6 pt-5 border-t border-slate-700">
          <button type="submit" class="btn btn-primary">
            <i data-lucide="save" style="width:14px;height:14px"></i>
            Enregistrer les paramètres
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
