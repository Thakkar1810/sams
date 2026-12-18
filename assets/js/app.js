(function () {
  const root = document.documentElement;
  const themeBtn = document.getElementById('themeBtn');

  // Resolve initial theme from localStorage or OS preference
  const getSavedTheme = () => {
    const saved = localStorage.getItem('sams-theme');
    if (saved === 'dark' || saved === 'light') return saved;
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  };

  const syncThemeUI = () => {
    const dark = root.getAttribute('data-bs-theme') === 'dark';
    if (themeBtn) {
      themeBtn.innerHTML = dark
        ? '<i class="bi bi-sun-fill"></i><span class="d-none d-sm-inline">Light</span>'
        : '<i class="bi bi-moon-stars-fill"></i><span class="d-none d-sm-inline">Dark</span>';
      themeBtn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      themeBtn.setAttribute('title', dark ? 'Switch to Light mode' : 'Switch to Dark mode');
    }
    syncCharts();
  };

  const syncCharts = () => {
    if (!window.Chart || !Chart.instances) return;
    const dark = root.getAttribute('data-bs-theme') === 'dark';
    const textCol = dark ? '#94a3b8' : '#64748b';
    const gridCol = dark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.06)';
    Object.values(Chart.instances).forEach(chart => {
      if (chart.options && chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
        chart.options.plugins.legend.labels.color = textCol;
      }
      if (chart.options && chart.options.scales) {
        Object.values(chart.options.scales).forEach(scale => {
          if (scale.ticks) scale.ticks.color = textCol;
          if (scale.grid) scale.grid.color = gridCol;
        });
      }
      chart.update();
    });
  };

  if (!root.getAttribute('data-bs-theme')) {
    root.setAttribute('data-bs-theme', getSavedTheme());
  }
  syncThemeUI();

  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-bs-theme', next);
      localStorage.setItem('sams-theme', next);
      syncThemeUI();
    });
  }

  // Expose helper for charts created after DOM ready
  window.samsChartTheme = () => {
    const dark = root.getAttribute('data-bs-theme') === 'dark';
    return {
      text: dark ? '#94a3b8' : '#64748b',
      grid: dark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(15, 23, 42, 0.06)',
      present: dark ? '#2dd4bf' : '#0d9488',
      absent: dark ? '#818cf8' : '#6366f1',
      manual: dark ? '#818cf8' : '#4f46e5',
      qr: dark ? '#2dd4bf' : '#0d9488'
    };
  };

  // Mobile sidebar drawer
  const sb = document.getElementById('sidebar');
  const bd = document.getElementById('backdrop');
  const mb = document.getElementById('menuBtn');
  if (mb && sb && bd) {
    const toggleSidebar = () => {
      sb.classList.toggle('show');
      bd.classList.toggle('show');
    };
    mb.onclick = toggleSidebar;
    bd.onclick = toggleSidebar;
  }

  // Confirmation dialog for any <form data-confirm="...">
  const modalEl = document.getElementById('confirmModal');
  if (modalEl && window.bootstrap) {
    const modal = new bootstrap.Modal(modalEl);
    let pending = null;
    document.addEventListener('submit', e => {
      const f = e.target;
      if (!f.dataset || !f.dataset.confirm || f.dataset.ok) return;
      e.preventDefault();
      document.getElementById('confirmText').textContent = f.dataset.confirm;
      pending = f;
      modal.show();
    });
    const okBtn = document.getElementById('confirmOk');
    if (okBtn) {
      okBtn.onclick = () => {
        if (pending) {
          pending.dataset.ok = '1';
          modal.hide();
          pending.requestSubmit ? pending.requestSubmit() : pending.submit();
        }
      };
    }
  }

  // Live table filter: <input data-filter="#tableId">
  document.querySelectorAll('[data-filter]').forEach(inp => {
    inp.addEventListener('input', () => {
      const v = inp.value.toLowerCase();
      document.querySelectorAll(inp.dataset.filter + ' tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(v) ? '' : 'none';
      });
    });
  });

  // Show/hide password buttons
  document.querySelectorAll('[data-toggle-pw]').forEach(b => {
    b.addEventListener('click', () => {
      const i = document.querySelector(b.dataset.togglePw);
      if (!i) return;
      i.type = i.type === 'password' ? 'text' : 'password';
      b.innerHTML = i.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
  });

  // Fill edit modals from data-* attributes
  document.querySelectorAll('[data-edit]').forEach(btn => {
    btn.addEventListener('click', () => {
      const m = document.querySelector(btn.dataset.edit);
      if (!m || !window.bootstrap) return;
      Object.entries(btn.dataset).forEach(([k, v]) => {
        const f = m.querySelector('[name="' + k + '"]');
        if (f) f.value = v;
      });
      bootstrap.Modal.getOrCreateInstance(m).show();
    });
  });

  // Subtle count-up animation for integer KPI numbers
  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('.stat .num[data-count]').forEach(el => {
      const target = parseInt(el.dataset.count, 10);
      if (isNaN(target) || target <= 0) return;
      const start = performance.now();
      const dur = 480;
      const step = now => {
        const p = Math.min(1, (now - start) / dur);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(target * eased);
        if (p < 1) requestAnimationFrame(step);
        else el.textContent = target;
      };
      requestAnimationFrame(step);
    });
  }
})();
