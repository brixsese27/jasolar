(function () {
  'use strict';

  const THEME_KEY = 'jasolar_admin_theme';
  const root = document.documentElement;
  const themeButtons = document.querySelectorAll('[data-admin-theme-toggle]');

  function applyTheme(theme) {
    const clean = theme === 'dark' ? 'dark' : 'light';
    root.setAttribute('data-admin-theme', clean);
    themeButtons.forEach(function (btn) {
      btn.setAttribute('aria-pressed', clean === 'dark' ? 'true' : 'false');
      const label = btn.querySelector('[data-admin-theme-label]');
      if (label) {
        label.textContent = clean === 'dark' ? 'Light Mode' : 'Dark Mode';
      }
    });
  }

  try {
    const saved = window.localStorage.getItem(THEME_KEY);
    if (saved === 'dark' || saved === 'light') {
      applyTheme(saved);
    } else {
      applyTheme('light');
    }
  } catch (e) {
    applyTheme('light');
  }

  themeButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const next = root.getAttribute('data-admin-theme') === 'dark' ? 'light' : 'dark';
      root.classList.add('is-theme-switching');
      applyTheme(next);
      void root.offsetWidth;
      root.classList.remove('is-theme-switching');
      try {
        window.localStorage.setItem(THEME_KEY, next);
      } catch (e) {
      }
    });
  });

  const shell = document.querySelector('[data-admin-shell]');
  const openBtn = document.querySelector('[data-admin-nav-open]');
  const closeBtns = document.querySelectorAll('[data-admin-nav-close]');

  function toggleNav(open) {
    if (!shell) return;
    shell.classList.toggle('is-nav-open', open);
    if (openBtn) {
      openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  }

  if (openBtn) {
    openBtn.addEventListener('click', function () {
      toggleNav(!shell.classList.contains('is-nav-open'));
    });
  }
  closeBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      toggleNav(false);
    });
  });

  const driverSelect = document.querySelector('[data-db-driver-select]');
  const mysqlFields = document.querySelector('[data-mysql-fields]');
  function syncDbFields() {
    if (!driverSelect || !mysqlFields) return;
    const isSqlite = driverSelect.value === 'sqlite';
    mysqlFields.classList.toggle('is-hidden', isSqlite);
  }
  if (driverSelect) {
    driverSelect.addEventListener('change', syncDbFields);
    syncDbFields();
  }

  const mailModeSelect = document.querySelector('[data-mail-mode-select]');
  function syncMailModeFields() {
    if (!mailModeSelect) return;
    const mode = mailModeSelect.value || 'smtp';
    document.querySelectorAll('[data-mail-mode-group]').forEach(function (group) {
      group.classList.toggle('is-hidden', group.getAttribute('data-mail-mode-group') !== mode);
    });
    const hostEl = document.getElementById('dev-smtp-host');
    const portEl = document.getElementById('dev-smtp-port');
    const userEl = document.getElementById('dev-smtp-user');
    const isSmtp = mode === 'smtp';
    if (hostEl) hostEl.required = isSmtp;
    if (portEl) portEl.required = isSmtp;
    if (userEl) userEl.required = isSmtp;
  }
  if (mailModeSelect) {
    mailModeSelect.addEventListener('change', syncMailModeFields);
    syncMailModeFields();
  }

  document.querySelectorAll('[data-sq-select]').forEach(function (selectEl) {
    const targetSel = selectEl.getAttribute('data-sq-select');
    const customInput = targetSel ? document.querySelector(targetSel) : null;
    if (!customInput) return;
    function syncCustomQuestion() {
      const isCustom = selectEl.value === '__custom__';
      customInput.classList.toggle('is-hidden', !isCustom);
      customInput.required = isCustom;
    }
    selectEl.addEventListener('change', syncCustomQuestion);
    syncCustomQuestion();
  });

  document.querySelectorAll('[data-image-preview-input]').forEach(function (input) {
    input.addEventListener('change', function () {
      const targetSel = input.getAttribute('data-image-preview-input');
      const img = targetSel ? document.querySelector(targetSel) : null;
      const file = input.files && input.files[0];
      if (!img || !file) return;
      const reader = new FileReader();
      reader.onload = function (ev) {
        if (ev.target && typeof ev.target.result === 'string') {
          img.src = ev.target.result;
          img.classList.remove('is-hidden');
        }
      };
      reader.readAsDataURL(file);
    });
  });

  document.querySelectorAll('[data-table-filter]').forEach(function (input) {
    input.addEventListener('input', function () {
      const target = document.querySelector(input.getAttribute('data-table-filter') || '');
      if (!target) return;
      const q = input.value.trim().toLowerCase();
      target.querySelectorAll('[data-filter-item]').forEach(function (item) {
        const match = q === '' || item.textContent.toLowerCase().includes(q);
        item.classList.toggle('is-hidden', !match);
      });
    });
  });

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });
})();
