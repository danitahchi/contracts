/* Contract Management System – front-end behaviour (no dependencies beyond Bootstrap 5). */
(function () {
  'use strict';
  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  /* ---- Confirmation dialog for forms with data-confirm ---- */
  const confirmEl = $('#confirmModal');
  const confirmModal = confirmEl && window.bootstrap ? new bootstrap.Modal(confirmEl) : null;
  let pendingForm = null;
  document.addEventListener('submit', (ev) => {
    const form = ev.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
      ev.preventDefault();
      pendingForm = form;
      if (confirmModal) {
        $('#confirmModalBody').textContent = form.dataset.confirm;
        confirmModal.show();
      } else if (window.confirm(form.dataset.confirm)) {
        form.dataset.confirmed = '1';
        form.requestSubmit();
      }
      return;
    }
    // Loading indicator on submit buttons (forms that are not plain GET filters)
    if (form.method.toLowerCase() === 'post') {
      const btn = ev.submitter || $('button[type=submit], button:not([type])', form);
      if (btn && !btn.classList.contains('is-loading')) {
        btn.classList.add('is-loading');
        btn.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
        setTimeout(() => { btn.disabled = true; }, 0);
      }
    }
  });
  if (confirmEl) {
    $('#confirmModalOk').addEventListener('click', () => {
      if (!pendingForm) return;
      pendingForm.dataset.confirmed = '1';
      confirmModal.hide();
      pendingForm.requestSubmit();
    });
    confirmEl.addEventListener('hidden.bs.modal', () => {
      if (pendingForm && pendingForm.dataset.confirmed !== '1') pendingForm = null;
    });
  }

  /* ---- Tabs: open from URL hash and keep the hash in sync ---- */
  const openTabFromHash = () => {
    if (!location.hash) return;
    const trigger = $(`[data-bs-toggle="tab"][data-bs-target="${CSS.escape(location.hash)}"]`);
    if (trigger && window.bootstrap) bootstrap.Tab.getOrCreateInstance(trigger).show();
  };
  openTabFromHash();
  $$('a[data-open-tab]').forEach((a) => a.addEventListener('click', (ev) => {
    ev.preventDefault();
    history.replaceState(null, '', a.getAttribute('href'));
    openTabFromHash();
    const tabs = $('.nav-tabs');
    if (tabs) tabs.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }));
  window.addEventListener('hashchange', openTabFromHash);
  $$('[data-bs-toggle="tab"]').forEach((t) => t.addEventListener('shown.bs.tab', () => {
    history.replaceState(null, '', t.dataset.bsTarget);
  }));

  /* ---- Filter long <select> lists with a search box ---- */
  $$('[data-filter-select]').forEach((input) => {
    const select = $(input.dataset.filterSelect);
    if (!select) return;
    input.addEventListener('input', () => {
      const term = input.value.trim().toLowerCase();
      let firstVisible = null;
      Array.from(select.options).forEach((o) => {
        const show = !o.value || o.text.toLowerCase().includes(term);
        o.hidden = !show;
        if (show && o.value && !firstVisible) firstVisible = o;
      });
      if (term && select.selectedOptions[0] && select.selectedOptions[0].hidden && firstVisible) firstVisible.selected = true;
    });
  });

  /* ---- Select-all checkbox for bulk actions ---- */
  $$('[data-check-all]').forEach((master) => {
    master.addEventListener('change', () => {
      $$(master.dataset.checkAll).forEach((cb) => { cb.checked = master.checked; });
    });
  });

  /* ---- Flag switches enable/disable their date field ---- */
  $$('[data-toggles]').forEach((sw) => {
    const target = $(sw.dataset.toggles);
    if (!target) return;
    const sync = () => { target.disabled = !sw.checked; };
    sw.addEventListener('change', sync);
    sync();
  });

  /* ---- Contract type → default PSGENS ---- */
  const typeSel = $('#f_pco_code_contracttype');
  const psgens = $('#f_pco_psgens');
  if (typeSel && psgens) {
    typeSel.addEventListener('change', () => {
      const def = typeSel.selectedOptions[0] ? typeSel.selectedOptions[0].dataset.psgens : '';
      if (def && !psgens.value) psgens.value = def;
    });
  }

  /* ---- Contract detail value input adapts to the detail type ---- */
  const detailType = $('#f_cde_code_details');
  const valueWrap = $('#detail-value-wrap');
  if (detailType && valueWrap) {
    const BOOL = ['boolean', 'bool', 'yesno', 'yes/no', 'logical'];
    const NUM = ['number', 'numeric', 'integer', 'int', 'double', 'decimal', 'currency'];
    const splitList = (s) => {
      if (!s) return [];
      const sep = s.includes(';') ? ';' : (s.includes('|') ? '|' : (s.includes('\n') ? '\n' : ','));
      return s.split(sep).map((v) => v.trim()).filter(Boolean);
    };
    const makeSelect = (choices, value, invalid) => {
      const sel = document.createElement('select');
      sel.className = 'form-select' + invalid;
      sel.add(new Option('— Select —', ''));
      choices.forEach((c) => sel.add(new Option(c, c, false, c === value)));
      if (value && !choices.includes(value)) sel.add(new Option(value + ' (current)', value, true, true));
      return sel;
    };
    const render = (initial) => {
      const opt = detailType.selectedOptions[0];
      const holder = $('.value-holder', valueWrap);
      const current = $('[name="cde_value"]', holder);
      let value = current ? current.value : '';
      const invalid = current && current.classList.contains('is-invalid') ? ' is-invalid' : '';
      const type = opt && opt.value ? (opt.dataset.type || '') : '';
      const list = opt && opt.value ? splitList(opt.dataset.values) : [];
      // A new detail type starts from its own default value instead of keeping the previous type's value.
      if (!initial) value = opt && opt.value ? (opt.dataset.default || '') : '';
      let el;
      if (list.length) {
        el = makeSelect(list, value, invalid);
      } else if (BOOL.includes(type)) {
        el = makeSelect(['Yes', 'No'], value, invalid);
      } else {
        el = document.createElement('input');
        el.type = type.includes('date') ? 'date' : (NUM.includes(type) ? 'number' : 'text');
        if (el.type === 'number') el.step = 'any';
        el.maxLength = 255;
        el.className = 'form-control' + invalid;
        el.value = value;
      }
      el.name = 'cde_value';
      el.id = 'f_cde_value';
      holder.replaceChildren(el);
      $('.value-hint', valueWrap).textContent = type ? 'Data type: ' + type : '';
    };
    detailType.addEventListener('change', () => render(false));
    render(true);
  }

  /* ---- Attachment preview modal ---- */
  const prevEl = $('#previewModal');
  if (prevEl && window.bootstrap) {
    const prev = new bootstrap.Modal(prevEl);
    document.addEventListener('click', (ev) => {
      const a = ev.target.closest('a[data-preview]');
      if (!a) return;
      ev.preventDefault();
      const body = $('#previewModalBody');
      body.innerHTML = '';
      if (a.dataset.preview === 'image') {
        const img = document.createElement('img');
        img.src = a.href; img.alt = a.dataset.title || '';
        body.appendChild(img);
      } else {
        const f = document.createElement('iframe');
        f.src = a.href; f.title = a.dataset.title || 'Preview';
        body.appendChild(f);
      }
      $('#previewModalTitle').textContent = a.dataset.title || 'Preview';
      $('#previewModalOpen').href = a.href;
      prev.show();
    });
    prevEl.addEventListener('hidden.bs.modal', () => { $('#previewModalBody').innerHTML = ''; });
  }

  /* ---- Charts (data provided as JSON in <script type="application/json" data-chart>) ---- */
  if (window.Chart) {
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    $$('script[data-chart]').forEach((node) => {
      const cfg = JSON.parse(node.textContent);
      const canvas = document.getElementById(node.dataset.chart);
      if (!canvas) return;
      cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false }, cfg.options || {});
      new Chart(canvas, cfg);
    });
  }
})();
