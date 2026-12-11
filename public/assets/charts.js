(function () {
  const dataEl = document.getElementById('patch-trends-data');
  const svg = document.getElementById('trend-svg');
  const tooltip = document.getElementById('trend-tooltip');
  const wrap = document.getElementById('trend-chart-wrap');
  if (!dataEl || !svg) return;

  let payload = {};
  try {
    payload = JSON.parse(dataEl.textContent || '{}');
  } catch (e) {
    return;
  }

  const series = payload.series || [];
  if (!series.length) return;

  let mode = 'cumulative'; // 'cumulative' | 'monthly'

  function renderChart() {
    const W = 860;
    const H = 260;
    const padL = 46;
    const padR = 20;
    const padT = 20;
    const padB = 38;
    const chartW = W - padL - padR;
    const chartH = H - padT - padB;

    const values = series.map(function (d) {
      return mode === 'cumulative' ? Number(d.cumulative || 0) : Number(d.count || 0);
    });
    const maxVal = Math.max(1, Math.max.apply(null, values));

    let html = '';
    // Horizontal grid lines (4 steps)
    for (let i = 0; i <= 4; i++) {
      const y = padT + (chartH * i) / 4;
      const labelVal = Math.round(maxVal * (1 - i / 4));
      html += '<line x1="' + padL + '" y1="' + y.toFixed(1) + '" x2="' + (W - padR) + '" y2="' + y.toFixed(1) + '" stroke="currentColor" stroke-opacity="0.1" stroke-dasharray="3 3"/>';
      html += '<text x="' + (padL - 8) + '" y="' + (y + 4).toFixed(1) + '" text-anchor="end" font-size="11" fill="currentColor" opacity="0.65">' + labelVal + '</text>';
    }

    const barW = Math.max(8, (chartW / series.length) - 6);
    const points = [];

    series.forEach(function (d, idx) {
      const val = mode === 'cumulative' ? Number(d.cumulative || 0) : Number(d.count || 0);
      const xCenter = padL + ((idx + 0.5) * chartW) / series.length;
      const barH = (val / maxVal) * chartH;
      const yTop = padT + chartH - barH;
      points.push(xCenter.toFixed(1) + ',' + yTop.toFixed(1));

      if (mode === 'monthly') {
        const is2026 = d.ym.startsWith('2026');
        const fill = is2026 ? '#0284c7' : '#64748b';
        html += '<rect class="trend-bar" data-idx="' + idx + '" x="' + (xCenter - barW / 2).toFixed(1) + '" y="' + yTop.toFixed(1) + '" width="' + barW.toFixed(1) + '" height="' + Math.max(2, barH).toFixed(1) + '" rx="3" fill="' + fill + '"/>';
      }

      if (idx % 3 === 0 || idx === series.length - 1) {
        html += '<text x="' + xCenter.toFixed(1) + '" y="' + (H - 12) + '" text-anchor="middle" font-size="10.5" fill="currentColor" opacity="0.7">' + d.ym + '</text>';
      }
    });

    if (mode === 'cumulative') {
      const areaPts = padL + ',' + (padT + chartH) + ' ' + points.join(' ') + ' ' + (W - padR) + ',' + (padT + chartH);
      html += '<polygon points="' + areaPts + '" fill="#0284c7" fill-opacity="0.16"/>';
      html += '<polyline points="' + points.join(' ') + '" fill="none" stroke="#0284c7" stroke-width="2.75" stroke-linejoin="round"/>';
      series.forEach(function (d, idx) {
        const pt = points[idx].split(',');
        html += '<circle class="trend-dot" data-idx="' + idx + '" cx="' + pt[0] + '" cy="' + pt[1] + '" r="4.5" fill="#0284c7" stroke="#ffffff" stroke-width="1.5"/>';
      });
    }

    svg.innerHTML = html;

    svg.querySelectorAll('[data-idx]').forEach(function (el) {
      el.addEventListener('mousemove', function (ev) {
        if (!tooltip || !wrap) return;
        const d = series[Number(el.getAttribute('data-idx'))];
        const rect = wrap.getBoundingClientRect();
        tooltip.innerHTML = '<strong>' + d.ym + '</strong><br>' +
          'Monthly Releases: <strong>' + d.count + '</strong><br>' +
          'Cumulative (2025–2026): <strong>' + d.cumulative + '</strong>';
        tooltip.style.left = Math.min(rect.width - 190, Math.max(8, ev.clientX - rect.left + 12)) + 'px';
        tooltip.style.top = Math.max(8, ev.clientY - rect.top - 52) + 'px';
        tooltip.hidden = false;
      });
      el.addEventListener('mouseleave', function () {
        if (tooltip) tooltip.hidden = true;
      });
    });
  }

  document.querySelectorAll('[data-trend-mode]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      mode = btn.getAttribute('data-trend-mode');
      document.querySelectorAll('[data-trend-mode]').forEach(function (b) {
        b.classList.toggle('btn-primary', b === btn);
      });
      renderChart();
    });
  });

  renderChart();

  // Severity Donut Chart
  const donutSvg = document.getElementById('severity-donut-svg');
  const sevList = payload.by_severity || [];
  if (donutSvg && sevList.length) {
    const total = sevList.reduce(function (acc, s) { return acc + Number(s.cnt || 0); }, 0) || 1;
    const cx = 80;
    const cy = 80;
    const r = 56;
    const circ = 2 * Math.PI * r;
    let offset = 0;
    const colorMap = { critical: '#dc2626', high: '#d97706', important: '#f59e0b', medium: '#0284c7', moderate: '#38bdf8', low: '#64748b' };

    let dHtml = '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="none" stroke="var(--border)" stroke-width="20"/>';
    sevList.forEach(function (s) {
      const cnt = Number(s.cnt || 0);
      const frac = cnt / total;
      const dash = frac * circ;
      const col = colorMap[(s.severity || '').toLowerCase()] || '#0284c7';
      dHtml += '<circle cx="' + cx + '" cy="' + cy + '" r="' + r + '" fill="none" stroke="' + col + '" stroke-width="20" ' +
        'stroke-dasharray="' + dash.toFixed(2) + ' ' + circ.toFixed(2) + '" ' +
        'stroke-dashoffset="' + (-offset).toFixed(2) + '" transform="rotate(-90 80 80)">' +
        '<title>' + s.severity + ': ' + cnt + ' (' + Math.round(frac * 100) + '%)</title></circle>';
      offset += dash;
    });
    dHtml += '<text x="80" y="76" text-anchor="middle" font-size="18" font-weight="700" fill="currentColor">' + total + '</text>';
    dHtml += '<text x="80" y="94" text-anchor="middle" font-size="10" fill="currentColor" opacity="0.7">Advisories</text>';
    donutSvg.innerHTML = dHtml;
  }
})();
