/**
 * TalentFlow Admin JS
 * Modules: AjaxForm · DataTable · Toast · Modal · Charts
 */

'use strict';

// ═══════════════════════════════════════════════════
// 1. TOAST NOTIFICATIONS
// ═══════════════════════════════════════════════════

/**
 * @param {string} message
 * @param {'success'|'error'|'info'|'warning'} type
 * @param {number} duration  ms
 */
function showToast(message, type = 'info', duration = 4000) {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const icons = {
    success: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    error:   '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
    warning: '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    info:    '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
  };

  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.animation = 'toastIn .2s reverse forwards';
    setTimeout(() => toast.remove(), 200);
  }, duration);
}


// ═══════════════════════════════════════════════════
// 2. AJAX FORM
// ═══════════════════════════════════════════════════

const AjaxForm = {

  /**
   * POST JSON body, returns parsed JSON response.
   */
  postJson(url, data = {}) {
    return fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': window.CSRF_TOKEN || '',
      },
      body: JSON.stringify(data),
    })
    .then(async res => {
      const json = await res.json().catch(() => ({ success: false, message: 'Réponse invalide du serveur.' }));
      if (!res.ok || !json.success) throw Object.assign(new Error(json.message || 'Erreur serveur'), { errors: json.errors });
      return json;
    });
  },

  /**
   * POST FormData (file uploads, mixed data).
   */
  postFormData(url, formData) {
    formData.append('_csrf', window.CSRF_TOKEN || '');
    return fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData,
    })
    .then(async res => {
      const json = await res.json().catch(() => ({ success: false, message: 'Réponse invalide.' }));
      if (!res.ok || !json.success) throw new Error(json.message || 'Erreur');
      return json;
    });
  },

  /**
   * Attach submit handler to a form element.
   * Shows inline validation errors and toast on result.
   */
  bind(formEl, onSuccess) {
    formEl.addEventListener('submit', async (e) => {
      e.preventDefault();

      // Clear prev errors
      formEl.querySelectorAll('.field-error').forEach(el => el.remove());
      formEl.querySelectorAll('.form-input.error').forEach(el => el.classList.remove('error'));

      const submitBtn = formEl.querySelector('[type=submit]');
      const origText  = submitBtn?.innerHTML;
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<svg class="animate-spin" style="width:14px;height:14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg> Traitement…`;
      }

      try {
        const data = Object.fromEntries(new FormData(formEl));
        const res  = await AjaxForm.postJson(formEl.action, data);

        showToast(res.message || 'Succès', 'success');
        if (typeof onSuccess === 'function') onSuccess(res);

      } catch (err) {
        showToast(err.message, 'error');

        // Show inline field errors
        if (err.errors) {
          Object.entries(err.errors).forEach(([field, msg]) => {
            const input = formEl.querySelector(`[name="${field}"]`);
            if (input) {
              input.classList.add('error');
              input.style.borderColor = '#ef4444';
              const span = document.createElement('span');
              span.className = 'field-error';
              span.style.cssText = 'display:block;font-size:11px;color:#f87171;margin-top:4px;';
              span.textContent = msg;
              input.closest('div')?.appendChild(span);
            }
          });
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origText;
        }
      }
    });
  },
};


// ═══════════════════════════════════════════════════
// 3. DATA TABLE
// ═══════════════════════════════════════════════════

class DataTable {
  /**
   * @param {string}  tableSelector  CSS selector for the <table>
   * @param {object}  options
   * @param {string}  options.searchSelector   input selector for live search
   * @param {string}  options.apiUrl           if set, re-fetch on filter change
   * @param {number}  options.perPage          rows per page (client-side only)
   */
  constructor(tableSelector, options = {}) {
    this.table   = document.querySelector(tableSelector);
    this.options = { perPage: 25, ...options };
    if (!this.table) return;

    this._bindSearch();
    this._bindColumnSort();
  }

  _bindSearch() {
    const input = this.options.searchSelector
      ? document.querySelector(this.options.searchSelector)
      : null;

    if (!input) return;

    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => this._filterRows(input.value.toLowerCase()), 250);
    });
  }

  _filterRows(query) {
    const tbody = this.table.querySelector('tbody');
    if (!tbody) return;
    tbody.querySelectorAll('tr').forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = text.includes(query) ? '' : 'none';
    });
  }

  _bindColumnSort() {
    this.table.querySelectorAll('th[data-sort]').forEach(th => {
      th.style.cursor = 'pointer';
      th.addEventListener('click', () => this._sortByColumn(th));
    });
  }

  _sortByColumn(th) {
    const colIndex  = [...th.parentElement.children].indexOf(th);
    const direction = th.dataset.dir === 'asc' ? -1 : 1;
    th.dataset.dir  = direction === 1 ? 'asc' : 'desc';

    const tbody = this.table.querySelector('tbody');
    const rows  = [...tbody.querySelectorAll('tr')];

    rows.sort((a, b) => {
      const aVal = a.children[colIndex]?.textContent.trim() || '';
      const bVal = b.children[colIndex]?.textContent.trim() || '';
      return aVal.localeCompare(bVal, 'fr', { numeric: true }) * direction;
    });

    rows.forEach(r => tbody.appendChild(r));

    // Visual indicator
    this.table.querySelectorAll('th[data-sort]').forEach(t => {
      t.classList.remove('sort-asc', 'sort-desc');
    });
    th.classList.add(direction === 1 ? 'sort-asc' : 'sort-desc');
  }

  /**
   * Server-side reload: fetches and replaces tbody.
   */
  async reload(url) {
    const tbody = this.table.querySelector('tbody');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="99" class="text-center py-8 text-slate-500">
      <svg class="animate-spin mx-auto mb-2" style="width:20px;height:20px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg>
      Chargement…
    </td></tr>`;

    try {
      const res  = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const json = await res.json();
      // Expected: { html: '<tr>…</tr>' }
      if (json.html) tbody.innerHTML = json.html;
      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="99" class="text-center py-8 text-red-400">Erreur de chargement</td></tr>`;
    }
  }
}


// ═══════════════════════════════════════════════════
// 4. MODAL HELPER
// ═══════════════════════════════════════════════════

const Modal = {
  open(id)  { document.getElementById(id)?.classList.remove('hidden'); },
  close(id) { document.getElementById(id)?.classList.add('hidden'); },

  confirm(message, onConfirm) {
    const id = '_confirmModal';
    let modal = document.getElementById(id);

    if (!modal) {
      modal = document.createElement('div');
      modal.id = id;
      modal.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.7)';
      modal.innerHTML = `
        <div style="background:#1e293b;border:1px solid #334155;border-radius:12px;padding:24px;max-width:380px;width:100%">
          <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
            <div style="width:36px;height:36px;border-radius:8px;background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.4);display:flex;align-items:center;justify-content:center">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <div>
              <div style="font-weight:600;color:#fff;font-size:14px">Confirmation requise</div>
              <div id="${id}_msg" style="font-size:13px;color:#94a3b8;margin-top:2px"></div>
            </div>
          </div>
          <div style="display:flex;gap:8px;justify-content:flex-end">
            <button id="${id}_cancel" style="padding:8px 16px;border-radius:8px;background:#1e293b;color:#94a3b8;border:1px solid #334155;font-size:13px;font-weight:600;cursor:pointer">Annuler</button>
            <button id="${id}_confirm" style="padding:8px 16px;border-radius:8px;background:#7f1d1d;color:#fca5a5;border:1px solid #991b1b;font-size:13px;font-weight:600;cursor:pointer">Confirmer</button>
          </div>
        </div>`;
      document.body.appendChild(modal);
    }

    document.getElementById(`${id}_msg`).textContent = message;
    modal.style.display = 'flex';

    const cleanup = () => { modal.style.display = 'none'; };

    document.getElementById(`${id}_cancel`).onclick  = cleanup;
    document.getElementById(`${id}_confirm`).onclick = () => { cleanup(); onConfirm(); };
  },
};


// ═══════════════════════════════════════════════════
// 5. MEDIA UPLOADER
// ═══════════════════════════════════════════════════

const MediaUploader = {
  init(dropZoneId, onUploaded) {
    const zone = document.getElementById(dropZoneId);
    if (!zone) return;

    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', ()  => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('drag-over');
      [...e.dataTransfer.files].forEach(f => this.upload(f, onUploaded));
    });

    const input = zone.querySelector('input[type=file]');
    input?.addEventListener('change', () => {
      [...input.files].forEach(f => this.upload(f, onUploaded));
    });
  },

  upload(file, callback) {
    const fd = new FormData();
    fd.append('file', file);
    fd.append('_csrf', window.CSRF_TOKEN || '');

    AjaxForm.postFormData('/admin/content/media/upload', fd)
      .then(res => {
        showToast(`${file.name} uploadé avec succès`, 'success');
        if (typeof callback === 'function') callback(res.data);
      })
      .catch(err => showToast(err.message, 'error'));
  },
};


// ═══════════════════════════════════════════════════
// 6. GLOBAL INIT
// ═══════════════════════════════════════════════════

document.addEventListener('DOMContentLoaded', () => {

  // Re-create Lucide icons after any DOM update
  if (typeof lucide !== 'undefined') lucide.createIcons();

  // Auto-bind all [data-ajax-form] forms
  document.querySelectorAll('form[data-ajax-form]').forEach(form => {
    AjaxForm.bind(form);
  });

  // Auto-init DataTable on [data-table]
  document.querySelectorAll('[data-table]').forEach(table => {
    new DataTable('#' + table.id, {
      searchSelector: table.dataset.search || null,
    });
  });

  // Close modals on backdrop click
  document.querySelectorAll('[data-modal-backdrop]').forEach(el => {
    el.addEventListener('click', e => {
      if (e.target === el) el.classList.add('hidden');
    });
  });

  // Confirm-delete buttons
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const msg = btn.dataset.confirm || 'Confirmer cette action ?';
      Modal.confirm(msg, () => {
        const href = btn.href;
        const form = btn.closest('form');
        if (href) window.location.href = href;
        else if (form) form.submit();
      });
    });
  });

  // Auto-hide alerts after 5s
  document.querySelectorAll('[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity .4s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 400);
    }, 5000);
  });

  // Active sidebar link highlight
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-link[href]').forEach(link => {
    if (link.getAttribute('href') !== '/admin' && path.startsWith(link.getAttribute('href'))) {
      link.classList.add('active');
    }
  });
});
