<?php
$pageTitle   = 'Banque de questions';
$currentPage = 'questions';
$breadcrumbs = [
  ['label' => 'Quiz Manager', 'url' => '/admin/quiz'],
  ['label' => 'Questions',    'url' => '/admin/quiz/questions'],
];
ob_start();
?>

<div class="flex items-center justify-between mb-6">
  <div>
    <h1 class="text-xl font-bold text-white">Banque de questions</h1>
    <p class="text-sm text-slate-500 mt-0.5">
      <?= number_format($questions['total']) ?> question(s) au total
    </p>
  </div>
  <div class="flex gap-2">
    <a href="/admin/quiz" class="btn btn-secondary btn-sm">
      <i data-lucide="arrow-left" style="width:13px;height:13px"></i> Quiz
    </a>
    <button onclick="openCreateModal()" class="btn btn-primary btn-sm">
      <i data-lucide="plus" style="width:13px;height:13px"></i> Nouvelle question
    </button>
  </div>
</div>

<!-- Filters -->
<form method="GET" class="admin-card mb-4">
  <div class="flex flex-wrap gap-3 items-end">
    <div>
      <label class="form-label">Catégorie</label>
      <select name="category" class="form-input py-2 text-sm" style="min-width:160px">
        <option value="">Toutes</option>
        <?php foreach ($categories as $cat): ?>
        <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($cat['name']) ?>
        </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">Difficulté</label>
      <select name="difficulty" class="form-input py-2 text-sm" style="min-width:140px">
        <option value="">Toutes</option>
        <?php for ($i = 1; $i <= 5; $i++): ?>
        <option value="<?= $i ?>" <?= $difficulty == $i ? 'selected' : '' ?>>
          Niveau <?= $i ?> <?= str_repeat('★', $i) ?>
        </option>
        <?php endfor; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-sm">
      <i data-lucide="filter" style="width:13px;height:13px"></i> Filtrer
    </button>
    <a href="/admin/quiz/questions" class="btn btn-secondary btn-sm">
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
          <th style="width:40px">#</th>
          <th>Question</th>
          <th>Catégorie</th>
          <th>Type</th>
          <th>Difficulté</th>
          <th>Points</th>
          <th>Actif</th>
          <th style="width:80px"></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($questions['data'])): ?>
        <tr><td colspan="8" class="text-center py-12 text-slate-500">
          <i data-lucide="help-circle" style="width:28px;height:28px;margin:0 auto 8px;display:block;opacity:.4"></i>
          Aucune question trouvée
        </td></tr>
        <?php else: ?>
        <?php foreach ($questions['data'] as $q): ?>
        <tr>
          <td class="text-xs text-slate-600 font-mono"><?= $q['id'] ?></td>
          <td>
            <div class="text-sm text-slate-200 max-w-md truncate"><?= htmlspecialchars($q['body']) ?></div>
            <?php if ($q['explanation']): ?>
            <div class="text-xs text-slate-600 truncate mt-0.5"><?= htmlspecialchars($q['explanation']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge badge-blue text-xs">
              <i data-lucide="tag" style="width:9px;height:9px"></i>
              <?= htmlspecialchars($q['category_name']) ?>
            </span>
          </td>
          <td>
            <?php
            $typeIcons = ['mcq'=>'list','open'=>'type','scale'=>'sliders-horizontal','boolean'=>'toggle-left','code'=>'code'];
            $typeLabels = ['mcq'=>'QCM','open'=>'Ouverte','scale'=>'Échelle','boolean'=>'Vrai/Faux','code'=>'Code'];
            ?>
            <span class="text-xs text-slate-400 flex items-center gap-1">
              <i data-lucide="<?= $typeIcons[$q['type']] ?? 'help-circle' ?>" style="width:12px;height:12px"></i>
              <?= $typeLabels[$q['type']] ?? $q['type'] ?>
            </span>
          </td>
          <td>
            <div class="flex gap-0.5">
              <?php for ($s = 1; $s <= 5; $s++): ?>
              <div class="w-2 h-2 rounded-full <?= $s <= $q['difficulty'] ? 'bg-brand-500' : 'bg-slate-700' ?>"></div>
              <?php endfor; ?>
            </div>
          </td>
          <td>
            <span class="text-sm font-semibold text-white"><?= $q['points'] ?></span>
            <span class="text-xs text-slate-600"> pts</span>
          </td>
          <td>
            <span class="badge <?= $q['is_active'] ? 'badge-green' : 'badge-gray' ?>">
              <i data-lucide="<?= $q['is_active'] ? 'check' : 'x' ?>" style="width:10px;height:10px"></i>
              <?= $q['is_active'] ? 'Oui' : 'Non' ?>
            </span>
          </td>
          <td>
            <div class="flex gap-1">
              <button onclick='editQuestion(<?= htmlspecialchars(json_encode($q), ENT_QUOTES) ?>)'
                class="btn btn-icon btn-secondary btn-sm" title="Modifier">
                <i data-lucide="pencil" style="width:12px;height:12px"></i>
              </button>
              <button onclick="deleteQuestion(<?= $q['id'] ?>)"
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
  <?php if ($questions['last_page'] > 1): ?>
  <div class="flex items-center justify-between px-4 py-3 border-t border-slate-800">
    <span class="text-xs text-slate-500">Page <?= $questions['current_page'] ?> / <?= $questions['last_page'] ?></span>
    <div class="flex gap-1">
      <?php for ($p = max(1,$questions['current_page']-2); $p <= min($questions['last_page'],$questions['current_page']+2); $p++): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"
        class="w-8 h-8 flex items-center justify-center rounded-lg text-xs
               <?= $p===$questions['current_page'] ? 'bg-brand-500 text-white' : 'bg-surface-800 text-slate-400 hover:bg-slate-700' ?>">
        <?= $p ?>
      </a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- CREATE/EDIT MODAL -->
<div id="questionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
     style="background:rgba(0,0,0,.7)">
  <div class="admin-card w-full max-w-2xl max-h-[90vh] overflow-y-auto">
    <div class="flex items-center justify-between mb-5">
      <h3 id="modalTitle" class="font-semibold text-white flex items-center gap-2">
        <i data-lucide="circle-help" style="width:15px;height:15px;color:#3b6ef8"></i>
        Nouvelle question
      </h3>
      <button onclick="closeModal()" class="btn btn-icon btn-secondary btn-sm">
        <i data-lucide="x" style="width:14px;height:14px"></i>
      </button>
    </div>

    <form id="questionForm" onsubmit="submitQuestion(event)">
      <input type="hidden" id="qId" name="id" value="">

      <div class="grid grid-cols-2 gap-4 mb-4">
        <div>
          <label class="form-label">Catégorie *</label>
          <select name="category_id" id="qCategory" class="form-input py-2 text-sm" required>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">Type *</label>
          <select name="type" id="qType" class="form-input py-2 text-sm" onchange="updateTypeUI()">
            <option value="mcq">QCM</option>
            <option value="open">Question ouverte</option>
            <option value="boolean">Vrai / Faux</option>
            <option value="scale">Échelle (1-5)</option>
            <option value="code">Code</option>
          </select>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Énoncé de la question *</label>
        <textarea name="body" id="qBody" rows="3" required class="form-input resize-none"
          placeholder="Rédigez votre question ici…"></textarea>
      </div>

      <!-- MCQ Options -->
      <div id="mcqBlock" class="mb-4">
        <label class="form-label">Options de réponse</label>
        <div id="optionsList" class="space-y-2">
          <div class="flex gap-2">
            <input type="text" name="options[]" placeholder="Option A" class="form-input text-sm flex-1">
            <button type="button" onclick="addOption()" class="btn btn-secondary btn-sm">
              <i data-lucide="plus" style="width:12px;height:12px"></i>
            </button>
          </div>
          <div class="flex gap-2">
            <input type="text" name="options[]" placeholder="Option B" class="form-input text-sm flex-1">
            <button type="button" onclick="removeOption(this)" class="btn btn-danger btn-sm">
              <i data-lucide="minus" style="width:12px;height:12px"></i>
            </button>
          </div>
        </div>
        <div class="mt-3">
          <label class="form-label">Réponse(s) correcte(s) — index 0,1,2…</label>
          <input type="text" name="correct" id="qCorrect" placeholder="0" class="form-input text-sm" style="width:120px">
        </div>
      </div>

      <div class="grid grid-cols-3 gap-4 mb-4">
        <div>
          <label class="form-label">Difficulté</label>
          <select name="difficulty" id="qDifficulty" class="form-input py-2 text-sm">
            <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?= $i ?>">Niveau <?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div>
          <label class="form-label">Points</label>
          <input type="number" name="points" id="qPoints" value="10" min="1"
            class="form-input py-2 text-sm">
        </div>
        <div class="flex items-end pb-1">
          <label class="flex items-center gap-2 cursor-pointer text-sm text-slate-300">
            <input type="checkbox" name="is_active" id="qActive" checked class="rounded">
            Active
          </label>
        </div>
      </div>

      <div class="mb-5">
        <label class="form-label">Explication (feedback après réponse)</label>
        <textarea name="explanation" id="qExplanation" rows="2" class="form-input resize-none text-sm"
          placeholder="Optionnel — affiché si la réponse est incorrecte"></textarea>
      </div>

      <div class="flex justify-end gap-2 pt-4 border-t border-slate-700">
        <button type="button" onclick="closeModal()" class="btn btn-secondary">Annuler</button>
        <button type="submit" class="btn btn-primary">
          <i data-lucide="save" style="width:14px;height:14px"></i> Enregistrer
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openCreateModal() {
  document.getElementById('modalTitle').innerHTML = '<i data-lucide="circle-plus" style="width:15px;height:15px;color:#3b6ef8"></i> Nouvelle question';
  document.getElementById('questionForm').reset();
  document.getElementById('qId').value = '';
  document.getElementById('questionModal').classList.remove('hidden');
  lucide.createIcons();
}
function closeModal() { document.getElementById('questionModal').classList.add('hidden'); }

function editQuestion(q) {
  document.getElementById('modalTitle').innerHTML = '<i data-lucide="pencil" style="width:15px;height:15px;color:#3b6ef8"></i> Modifier la question';
  document.getElementById('qId').value        = q.id;
  document.getElementById('qBody').value      = q.body;
  document.getElementById('qCategory').value  = q.category_id;
  document.getElementById('qType').value      = q.type;
  document.getElementById('qDifficulty').value= q.difficulty;
  document.getElementById('qPoints').value    = q.points;
  document.getElementById('qExplanation').value = q.explanation || '';
  document.getElementById('questionModal').classList.remove('hidden');
  lucide.createIcons();
}

function addOption() {
  const list = document.getElementById('optionsList');
  const n = list.children.length;
  const labels = ['A','B','C','D','E','F'];
  const div = document.createElement('div');
  div.className = 'flex gap-2';
  div.innerHTML = `<input type="text" name="options[]" placeholder="Option ${labels[n] || n}" class="form-input text-sm flex-1">
    <button type="button" onclick="removeOption(this)" class="btn btn-danger btn-sm"><i data-lucide="minus" style="width:12px;height:12px"></i></button>`;
  list.appendChild(div);
  lucide.createIcons();
}

function removeOption(btn) {
  const list = document.getElementById('optionsList');
  if (list.children.length > 2) btn.closest('div').remove();
}

function updateTypeUI() {
  const type = document.getElementById('qType').value;
  const mcq  = document.getElementById('mcqBlock');
  mcq.style.display = (type === 'mcq') ? '' : 'none';
}

function submitQuestion(e) {
  e.preventDefault();
  const form = document.getElementById('questionForm');
  const data = new FormData(form);
  const id   = document.getElementById('qId').value;
  const url  = id ? '/admin/quiz/questions/' + id : '/admin/quiz/questions';
  data.append('_csrf', CSRF_TOKEN);

  AjaxForm.postFormData(url, data)
    .then(r => { showToast(r.message, 'success'); closeModal(); setTimeout(() => location.reload(), 800); })
    .catch(err => showToast(err.message, 'error'));
}

function deleteQuestion(id) {
  if (!confirm('Supprimer cette question ?')) return;
  AjaxForm.postJson('/admin/quiz/questions/' + id + '/delete', { _csrf: CSRF_TOKEN })
    .then(r => { showToast(r.message, 'success'); setTimeout(() => location.reload(), 600); })
    .catch(e => showToast(e.message, 'error'));
}
</script>

<?php
$contentView = ob_get_clean();
require dirname(__DIR__) . '/layout.php';
