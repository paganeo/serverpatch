(function () {
  const container = document.getElementById('interactive-world-map');
  const dataEl = document.getElementById('world-map-data');
  if (!container || !dataEl) return;

  let mapData = {};
  try {
    mapData = JSON.parse(dataEl.textContent || '{}');
  } catch (e) {
    return;
  }

  const ISO2_TO_ISO3 = {
    US: 'USA', GB: 'GBR', DE: 'DEU', CA: 'CAN', AT: 'AUT',
    FR: 'FRA', JP: 'JPN', AU: 'AUS', BR: 'BRA', NL: 'NLD',
    CH: 'CHE', SE: 'SWE', FI: 'FIN', IN: 'IND', CN: 'CHN'
  };

  const byIso3 = {};
  (mapData.countries || []).forEach(function (row) {
    const iso3 = ISO2_TO_ISO3[row.country_code] || row.country_code;
    byIso3[iso3] = row;
  });

  const VENDOR_PINS = [
    { iso3: 'USA', lon: -98.5, lat: 39.8, label: 'United States (Red Hat, Microsoft, AWS, IBM, FreeBSD)' },
    { iso3: 'GBR', lon: -1.5, lat: 52.5, label: 'United Kingdom (Canonical Ubuntu)' },
    { iso3: 'DEU', lon: 10.4, lat: 51.1, label: 'Germany (SUSE)' },
    { iso3: 'CAN', lon: -106.3, lat: 56.1, label: 'Canada (OpenBSD)' },
    { iso3: 'AUT', lon: 14.5, lat: 47.5, label: 'Austria (Proxmox)' }
  ];

  const W = 1000;
  const H = 500;
  let currentMetric = 'total_advisories';
  let scale = 1;
  let panX = 0;
  let panY = 0;
  let isDragging = false;
  let dragStartX = 0;
  let dragStartY = 0;

  function project(lon, lat) {
    const clampedLat = Math.max(-60, Math.min(82, lat));
    const x = ((lon + 180) / 360) * W;
    const rad = (clampedLat * Math.PI) / 180;
    const mercN = Math.log(Math.tan(Math.PI / 4 + rad / 2));
    const maxMerc = Math.log(Math.tan(Math.PI / 4 + (82 * Math.PI) / 360));
    const minMerc = Math.log(Math.tan(Math.PI / 4 + (-60 * Math.PI) / 360));
    const y = ((maxMerc - mercN) / (maxMerc - minMerc)) * H;
    return [x, y];
  }

  function ringToPath(ring) {
    let d = '';
    for (let i = 0; i < ring.length; i++) {
      const pt = project(ring[i][0], ring[i][1]);
      d += (i === 0 ? 'M' : 'L') + pt[0].toFixed(1) + ',' + pt[1].toFixed(1);
    }
    return d + 'Z';
  }

  function featureToPath(geom) {
    if (!geom) return '';
    if (geom.type === 'Polygon') {
      return geom.coordinates.map(ringToPath).join(' ');
    }
    if (geom.type === 'MultiPolygon') {
      return geom.coordinates.map(function (poly) {
        return poly.map(ringToPath).join(' ');
      }).join(' ');
    }
    return '';
  }

  function colorForValue(val, metric) {
    if (!val || val <= 0) return 'var(--map-land)';
    if (metric === 'unpatched_count' || metric === 'kev_count') {
      return val >= 5 ? '#dc2626' : '#f97316';
    }
    if (metric === 'high_critical_count') {
      return val >= 15 ? '#b91c1c' : (val >= 5 ? '#d97706' : '#0284c7');
    }
    return val >= 20 ? '#0369a1' : (val >= 10 ? '#0284c7' : '#38bdf8');
  }

  const svg = document.getElementById('world-svg');
  const viewport = document.getElementById('world-viewport');
  const tooltip = document.getElementById('map-tooltip');
  const inspector = document.getElementById('map-inspector');

  function applyTransform() {
    if (viewport) {
      viewport.setAttribute('transform', 'translate(' + panX.toFixed(1) + ',' + panY.toFixed(1) + ') scale(' + scale.toFixed(2) + ')');
    }
  }

  function updateColors() {
    if (!viewport) return;
    viewport.querySelectorAll('.country-path').forEach(function (path) {
      const iso3 = path.getAttribute('data-iso3');
      const row = byIso3[iso3];
      const val = row ? Number(row[currentMetric] || 0) : 0;
      path.style.fill = colorForValue(val, currentMetric);
    });
  }

  function showInspector(iso3, countryName) {
    if (!inspector) return;
    const row = byIso3[iso3];
    if (!row) {
      inspector.innerHTML = '<strong>' + countryName + '</strong> (' + iso3 + ') &mdash; No primary OS vendor headquarters tracked here; covered by global Linux/BSD mirrors.';
      return;
    }
    inspector.innerHTML =
      '<strong>' + countryName + ' (' + row.country_code + ')</strong> &middot; Region: ' + row.region + '<br>' +
      'Advisories: <strong>' + row.total_advisories + '</strong> &middot; ' +
      'High/Critical: <strong>' + row.high_critical_count + '</strong> &middot; ' +
      'Unpatched: <strong>' + row.unpatched_count + '</strong> &middot; ' +
      'CISA KEV: <strong>' + row.kev_count + '</strong><br>' +
      '<span style="color:var(--text-muted);font-size:0.82rem;">Vendors: ' + (row.vendors || 'N/A') + '</span> ' +
      '<a href="/advisories" style="margin-left:0.5rem;font-size:0.82rem;">View Advisories &rarr;</a>';
  }

  fetch('/assets/world.geo.json')
    .then(function (r) { return r.json(); })
    .then(function (geo) {
      if (!viewport || !geo.features) return;
      const frag = document.createDocumentFragment();

      geo.features.forEach(function (f) {
        if (f.id === 'ATA') return; // omit Antarctica for cleaner server-ops framing
        const d = featureToPath(f.geometry);
        if (!d) return;
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        path.setAttribute('d', d);
        path.setAttribute('class', 'country-path');
        path.setAttribute('data-iso3', f.id || '');
        path.setAttribute('data-name', (f.properties && f.properties.name) || f.id || 'Country');
        path.setAttribute('tabindex', '0');

        path.addEventListener('mousemove', function (ev) {
          if (!tooltip) return;
          const rect = container.getBoundingClientRect();
          const name = path.getAttribute('data-name');
          const iso3 = path.getAttribute('data-iso3');
          const row = byIso3[iso3];
          tooltip.innerHTML = row
            ? '<strong>' + name + '</strong> (' + row.country_code + ')<br>' +
              'Advisories: ' + row.total_advisories + ' &middot; High/Crit: ' + row.high_critical_count + '<br>' +
              'Unpatched: ' + row.unpatched_count + ' &middot; KEV: ' + row.kev_count
            : '<strong>' + name + '</strong><br>Global mirror coverage (0 local vendors)';
          tooltip.style.left = Math.min(rect.width - 210, Math.max(8, ev.clientX - rect.left + 12)) + 'px';
          tooltip.style.top = Math.max(8, ev.clientY - rect.top - 52) + 'px';
          tooltip.hidden = false;
        });

        path.addEventListener('mouseleave', function () {
          if (tooltip) tooltip.hidden = true;
        });

        path.addEventListener('click', function () {
          viewport.querySelectorAll('.country-path.is-selected').forEach(function (el) {
            el.classList.remove('is-selected');
          });
          path.classList.add('is-selected');
          showInspector(path.getAttribute('data-iso3'), path.getAttribute('data-name'));
        });

        frag.appendChild(path);
      });

      // Render vendor origin pins on top
      VENDOR_PINS.forEach(function (pin) {
        const pt = project(pin.lon, pin.lat);
        const row = byIso3[pin.iso3];
        if (!row) return;
        const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        const pulse = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        pulse.setAttribute('cx', pt[0].toFixed(1));
        pulse.setAttribute('cy', pt[1].toFixed(1));
        pulse.setAttribute('r', '8');
        pulse.setAttribute('class', 'map-pin-halo');

        const dot = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        dot.setAttribute('cx', pt[0].toFixed(1));
        dot.setAttribute('cy', pt[1].toFixed(1));
        dot.setAttribute('r', '4');
        dot.setAttribute('class', 'map-pin-core');
        const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        title.textContent = pin.label + ' — ' + row.total_advisories + ' advisories';
        dot.appendChild(title);

        g.appendChild(pulse);
        g.appendChild(dot);
        frag.appendChild(g);
      });

      viewport.appendChild(frag);
      updateColors();
    });

  // Metric buttons
  document.querySelectorAll('[data-map-metric]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      currentMetric = btn.getAttribute('data-map-metric');
      document.querySelectorAll('[data-map-metric]').forEach(function (b) {
        b.classList.toggle('btn-primary', b === btn);
      });
      updateColors();
    });
  });

  // Zoom & Pan controls
  const zoomIn = document.getElementById('map-zoom-in');
  const zoomOut = document.getElementById('map-zoom-out');
  const zoomReset = document.getElementById('map-zoom-reset');
  if (zoomIn) zoomIn.addEventListener('click', function () { scale = Math.min(4, scale + 0.5); applyTransform(); });
  if (zoomOut) zoomOut.addEventListener('click', function () { scale = Math.max(1, scale - 0.5); if (scale === 1) { panX = 0; panY = 0; } applyTransform(); });
  if (zoomReset) zoomReset.addEventListener('click', function () { scale = 1; panX = 0; panY = 0; applyTransform(); });

  if (svg) {
    svg.addEventListener('mousedown', function (ev) {
      if (scale <= 1) return;
      isDragging = true;
      dragStartX = ev.clientX - panX;
      dragStartY = ev.clientY - panY;
    });
    window.addEventListener('mousemove', function (ev) {
      if (!isDragging) return;
      panX = Math.max(-W * (scale - 1), Math.min(0, ev.clientX - dragStartX));
      panY = Math.max(-H * (scale - 1), Math.min(0, ev.clientY - dragStartY));
      applyTransform();
    });
    window.addEventListener('mouseup', function () { isDragging = false; });
  }
})();
