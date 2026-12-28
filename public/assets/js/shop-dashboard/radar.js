/* The radar of a client's profile, from 0 to 100 on each axis: Fidélité, and the record of a B2B client. */
(function () {
  'use strict';
  const { esc } = window.DashTfb;
  window.DashRadar = function (series, axes, taille, maxv, titre) {
    const K = Object.keys(axes), n = K.length, cx = taille / 2, R = taille / 2 - 72, mx = maxv || 100;
    const ang = i => -Math.PI / 2 + 2 * Math.PI * i / n;
    const pt = (i, f) => (cx + R * f * Math.cos(ang(i))).toFixed(1) + ',' + (cx + R * f * Math.sin(ang(i))).toFixed(1);
    let h = '';
    [0.25, 0.5, 0.75, 1].forEach(f => { h += `<polygon points="${K.map((k, i) => pt(i, f)).join(' ')}" fill="none" stroke="var(--color-border-tertiary)"/>`; });
    K.forEach((k, i) => {
      const c = Math.cos(ang(i)), sn = Math.sin(ang(i));
      h += `<line x1="${cx}" y1="${cx}" x2="${pt(i, 1).split(',')[0]}" y2="${pt(i, 1).split(',')[1]}" stroke="var(--color-border-tertiary)"/>`;
      h += `<text x="${(cx + (R + 12) * c).toFixed(1)}" y="${(cx + (R + 12) * sn + (sn < -0.5 ? -4 : sn > 0.5 ? 12 : 4)).toFixed(1)}" font-size="11" text-anchor="${Math.abs(c) < 0.3 ? 'middle' : (c > 0 ? 'start' : 'end')}" fill="var(--color-text-muted)">${esc(axes[k])}</text>`;
    });
    series.filter(x => x && x.v).forEach(x => {
      h += `<polygon points="${K.map((k, i) => pt(i, Math.min(mx, Math.max(2, x.v[k] || 0)) / mx)).join(' ')}" fill="${x.c}" fill-opacity="${x.fond}" stroke="${x.c}" stroke-width="${x.w}" stroke-linejoin="round"/>`;
    });
    return `<svg viewBox="0 0 ${taille} ${taille}" class="fd-radar" role="img"${titre ? ` aria-label="${esc(titre)}"` : ''}>${h}</svg>`;
  };
})();
