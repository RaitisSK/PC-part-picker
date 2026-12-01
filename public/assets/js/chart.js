'use strict';
// Cenu vēstures grafiks: tīrs SVG bez bibliotēkām.
// renderPriceChart(series) -> SVG virkne; series = [{name, points:[{at:'YYYY-MM-DD HH:MM:SS', price:Number}]}]
const PALETTE = ['var(--accent)', '#e2b05a', '#e5857b', '#9aa7ff', '#8bd17c'];

function esc(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function fmt(v) { return v.toFixed(2).replace('.', ','); }
function ddmm(ms) {
  const d = new Date(ms);
  return String(d.getDate()).padStart(2, '0') + '.' + String(d.getMonth() + 1).padStart(2, '0');
}

function renderPriceChart(series) {
  const pts = series.flatMap((s) => s.points);
  if (!pts.length) return '<p class="muted">Nav datu</p>';

  const W = 640, H = 260, L = 58, R = 14, T = 14, B = 30;
  const time = (p) => new Date(String(p.at).replace(' ', 'T')).getTime();
  const times = pts.map(time);
  const prices = pts.map((p) => p.price);
  let t0 = Math.min(...times), t1 = Math.max(...times);
  if (t0 === t1) t1 = t0 + 86400000;
  let lo = Math.min(...prices), hi = Math.max(...prices);
  const pad = (hi - lo) * 0.1 || hi * 0.05 || 1;
  lo = Math.max(0, lo - pad); hi += pad;
  const x = (t) => L + ((t - t0) / (t1 - t0)) * (W - L - R);
  const y = (v) => T + (1 - (v - lo) / (hi - lo)) * (H - T - B);

  let out = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Cenu vēsture" xmlns="http://www.w3.org/2000/svg" font-family="monospace" font-size="11">`;
  for (let i = 0; i < 4; i++) {
    const v = lo + ((hi - lo) * i) / 3;
    out += `<line x1="${L}" x2="${W - R}" y1="${y(v).toFixed(1)}" y2="${y(v).toFixed(1)}" style="stroke:var(--border)"/>`
         + `<text x="${L - 8}" y="${(y(v) + 4).toFixed(1)}" text-anchor="end" style="fill:var(--muted)">${fmt(v)} €</text>`;
  }
  out += `<text x="${L}" y="${H - 8}" style="fill:var(--muted)">${ddmm(t0)}</text>`
       + `<text x="${W - R}" y="${H - 8}" text-anchor="end" style="fill:var(--muted)">${ddmm(t1)}</text>`;

  series.forEach((s, i) => {
    if (!s.points.length) return;
    const color = PALETTE[i % PALETTE.length];
    const coords = s.points.map((p) => `${x(time(p)).toFixed(1)},${y(p.price).toFixed(1)}`);
    if (coords.length > 1) {
      out += `<polyline fill="none" style="stroke:${color}" stroke-width="2" stroke-linejoin="round" points="${coords.join(' ')}"><title>${esc(s.name)}</title></polyline>`;
    }
    const last = coords[coords.length - 1].split(',');
    out += `<circle cx="${last[0]}" cy="${last[1]}" r="3.5" style="fill:${color}"><title>${esc(s.name)}: ${fmt(s.points[s.points.length - 1].price)} €</title></circle>`;
  });
  return out + '</svg>';
}

// Pārlūkā: elementi ar data-price-chart un data-series (JSON) tiek aizpildīti automātiski.
if (typeof document !== 'undefined') {
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-price-chart]').forEach((el) => {
      let series = [];
      try { series = JSON.parse(el.getAttribute('data-series') || '[]'); } catch (_) { /* tukšs grafiks */ }
      el.innerHTML = renderPriceChart(series);
      const legend = el.parentElement.querySelector('.chart-legend');
      if (legend) {
        legend.innerHTML = series.map((s, i) => `<span><i style="background:${PALETTE[i % PALETTE.length]}"></i>${esc(s.name)}</span>`).join('');
      }
    });
  });
}
if (typeof module !== 'undefined' && module.exports) module.exports = { renderPriceChart, PALETTE };
