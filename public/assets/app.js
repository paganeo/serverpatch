(function () {
  const root = document.documentElement;
  const savedTheme = localStorage.getItem('spa_theme');
  if (savedTheme === 'light' || savedTheme === 'dark') {
    root.setAttribute('data-theme', savedTheme);
  } else {
    root.setAttribute('data-theme', 'dark');
  }

  const themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', function () {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      localStorage.setItem('spa_theme', next);
    });
  }

  // Copyable update commands
  document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.getElementById(btn.getAttribute('data-copy-target'));
      if (!target) return;
      navigator.clipboard.writeText(target.textContent.trim()).then(function () {
        const orig = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(function () { btn.textContent = orig; }, 1500);
      });
    });
  });

  // OS family tabs in Update Commands card
  document.querySelectorAll('[data-cmd-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      const family = tab.getAttribute('data-cmd-tab');
      document.querySelectorAll('[data-cmd-tab]').forEach(function (t) {
        t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        t.classList.toggle('btn-primary', t === tab);
      });
      document.querySelectorAll('[data-cmd-panel]').forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-cmd-panel') !== family;
      });
    });
  });

  // Consent banner for GA4 / AdSense
  const banner = document.getElementById('consent-banner');
  const consent = localStorage.getItem('spa_consent');
  if (banner && !consent) {
    banner.hidden = false;
  }
  function applyConsent(granted) {
    localStorage.setItem('spa_consent', granted ? 'granted' : 'denied');
    if (banner) banner.hidden = true;
    if (typeof window.gtag === 'function') {
      window.gtag('consent', 'update', {
        analytics_storage: granted ? 'granted' : 'denied',
        ad_storage: granted ? 'granted' : 'denied'
      });
      if (granted) {
        window.gtag('event', 'page_view', {
          page_location: window.location.origin + window.location.pathname,
          page_title: document.title
        });
      }
    }
  }
  const acceptBtn = document.getElementById('consent-accept');
  const denyBtn = document.getElementById('consent-deny');
  if (acceptBtn) acceptBtn.addEventListener('click', function () { applyConsent(true); });
  if (denyBtn) denyBtn.addEventListener('click', function () { applyConsent(false); });

  // Interactive World Map tooltip
  const mapWrap = document.querySelector('.world-map-wrap');
  const tooltip = document.getElementById('map-tooltip');
  if (mapWrap && tooltip) {
    mapWrap.querySelectorAll('.map-region').forEach(function (el) {
      el.addEventListener('mousemove', function (ev) {
        const rect = mapWrap.getBoundingClientRect();
        const region = el.getAttribute('data-region') || 'Region';
        const total = el.getAttribute('data-total') || '0';
        const high = el.getAttribute('data-high') || '0';
        const unpatched = el.getAttribute('data-unpatched') || '0';
        const kev = el.getAttribute('data-kev') || '0';
        tooltip.innerHTML = '<strong>' + region + '</strong><br>' +
          'Advisories: ' + total + ' &middot; High/Crit: ' + high + '<br>' +
          'Unpatched: ' + unpatched + ' &middot; KEV: ' + kev;
        tooltip.style.left = Math.min(rect.width - 190, Math.max(8, ev.clientX - rect.left + 12)) + 'px';
        tooltip.style.top = Math.max(8, ev.clientY - rect.top - 48) + 'px';
        tooltip.hidden = false;
      });
      el.addEventListener('mouseleave', function () {
        tooltip.hidden = true;
      });
    });
  }
})();
