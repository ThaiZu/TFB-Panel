/**
 * Le banc de « Ma place dans le réseau » (la bande de comparaison, en tête de l'Opérationnel).
 *
 * Il charge les VRAIES feuilles du Panel (tokens.css, ui.css, dashboard.css, panel.css — donc la vraie police
 * FB Gotham) et le VRAI figures.js, avec un TF Buddy simulé : seule la lecture /dashboard/rapports/reseau est
 * nourrie (banc/*.json), les autres rendent une erreur — la bande est en tête, c'est elle qu'on regarde.
 *
 *   php -S 127.0.0.1:8099 -t .            # depuis la racine du dépôt
 *   node docs/maquettes/place-reseau/capturer.cjs [http://127.0.0.1:8099]
 */
const fs = require('fs'), path = require('path'), pw = require('playwright');
const ICI = __dirname, HOTE = process.argv[2] || 'http://127.0.0.1:8099';
const lire = n => fs.readFileSync(path.join(ICI, 'banc', n), 'utf8');

const page = reseau => `<!doctype html><html lang="fr"><meta charset="utf-8"><title>Ma place dans le réseau</title>
<link rel="stylesheet" href="/public/assets/css/franchise-ui/tokens.css">
<link rel="stylesheet" href="/public/assets/css/franchise-ui/ui.css">
<link rel="stylesheet" href="/public/assets/css/shop-dashboard/dashboard.css">
<link rel="stylesheet" href="/public/assets/css/shop-dashboard/panel.css">
<style>body{margin:0;background:var(--color-background,#faf7f2)}#sd{padding:18px 22px}</style>
<div id="sd"></div>
<script>
const RESEAU = ${reseau};
/* figures.js prend esc et fetch de DashTfb (panel.js) : le banc rend les deux. */
window.DashTfb = {
  esc: s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])),
  fetch(url) {
    const chemin = String(url).split('?')[0], bon = chemin === '/dashboard/rapports/reseau';
    return Promise.resolve(new Response(JSON.stringify(bon ? RESEAU : { error: 'pas de banc pour ' + chemin }),
      { status: bon ? 200 : 502, headers: { 'content-type': 'application/json' } }));
  },
};
</script>
<script src="/public/assets/js/shop-dashboard/figures.js"></script>
<script>
document.getElementById('sd').append(window.DashChiffres.racine(3, { nomShop: 'Gosselies', apiBase: '', aller: () => {}, vue: 'ops', date: '2026-12-30' }));
</script>`;

(async () => {
  const nav = await pw.chromium.launch({ args: ['--proxy-server=direct://', '--proxy-bypass-list=*'] });
  const prises = [['bande', 'reseau.json', 1920], ['bande-1440', 'reseau.json', 1440], ['bande-1180', 'reseau.json', 1180], ['bande-760', 'reseau.json', 760], ['insuffisant', 'insuffisant.json', 1920]];
  let ko = 0;
  for (const [nom, jeu, large] of prises) {
    const p = await nav.newPage({ viewport: { width: large, height: 900 }, deviceScaleFactor: 2 });
    p.on('pageerror', e => { ko++; console.log('  ✗ ' + nom + ' : ' + e.message); });
    await p.route('**/dashboard/rapports/**', r => r.abort());
    await p.goto(HOTE + '/docs/maquettes/place-reseau/', { waitUntil: 'domcontentloaded' }).catch(() => {});
    await p.setContent(page(lire(jeu)), { waitUntil: 'networkidle' });
    await p.waitForSelector('#sd .db-bench', { timeout: 8000 });
    await p.evaluate(() => document.fonts.ready);
    await p.waitForTimeout(150);
    await p.locator('#sd .db-bench').screenshot({ path: path.join(ICI, nom + '.png') });
    console.log('  ✓ ' + nom);
    await p.close();
  }
  await nav.close();
  process.exit(ko ? 1 : 0);
})();
