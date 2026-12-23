import { test } from '@playwright/test';

/*
 * Vérification de la page « Commande automatique SL Food » sur le serveur TEST, en lecture seule.
 * Le dépôt est public : le journal ne reçoit que des contrôles (oui/non, nombres, libellés de l'écran),
 * jamais de ligne de données. Ni capture, ni trace, ni vidéo : une trace garderait le mot de passe saisi.
 * Rien n'est validé ni envoyé : aucun clic sur « Valider ».
 */
test.use({ trace: 'off', screenshot: 'off', video: 'off' });

test('commande automatique SL Food sur TEST (lecture seule)', async ({ page }) => {
  const login = process.env.PANEL_TEST_LOGIN;
  const password = process.env.PANEL_TEST_PASSWORD;
  const out: Record<string, unknown> = {};
  const say = (k: string, v: unknown) => { out[k] = v; console.log(`CHECK ${k}: ${JSON.stringify(v)}`); };
  if (!login || !password) { say('compte_de_test', 'absent'); return; }

  const errors: string[] = [];
  const failed: string[] = [];
  const clean = (s: string) => s.replace(/https?:\/\/[^\s)"']+/g, u => { try { return new URL(u).pathname; } catch { return '<url>'; } }).slice(0, 200);
  page.on('pageerror', e => errors.push('uncaught: ' + clean(e.message)));
  page.on('console', m => { if (m.type() === 'error') errors.push(clean(m.text())); });
  page.on('response', r => { if (r.status() >= 400) failed.push(`${r.status()} ${new URL(r.url()).pathname}`); });

  await page.setViewportSize({ width: 1280, height: 900 });
  await page.goto('./');
  await page.locator('input[name="login"]').fill(login);
  await page.locator('input[name="password"]').fill(password);
  await Promise.all([page.waitForLoadState('load'), page.locator('form button').first().click()]);
  await page.waitForLoadState('networkidle').catch(() => {});
  say('connecte', (await page.locator('input[name="password"]').count()) === 0);

  const res = await page.goto('material-orders/auto', { waitUntil: 'networkidle' });
  say('statut_http', res?.status());
  say('adresse_finale', new URL(page.url()).pathname);
  say('langue_page', await page.locator('html').getAttribute('lang'));
  say('page_presente', (await page.locator('#ar-root').count()) === 1);

  say('donnees', await page.evaluate(() => {
    const el = document.getElementById('ar-data');
    if (!el) return null;
    const d = JSON.parse(el.textContent || 'null');
    if (!d) return null;
    const lines = Array.isArray(d.lines) ? d.lines : [];
    return {
      erreur: d.error || null,
      fournisseur_central: !!d.supplier,
      jours_de_livraison: d.delivery_days ?? null,
      delai_heures: d.lead_time_hours ?? null,
      periode_jours: d.period_days ?? null,
      livraisons_au_calendrier: Array.isArray(d.schedule) ? d.schedule.length : null,
      minimum_de_commande_connu: d.min_order_value != null,
      matieres: lines.length,
      matieres_avec_besoin: lines.filter((l: any) => l.need > 0).length,
      emballages_proposes: lines.reduce((s: number, l: any) => s + (l.proposed || 0), 0),
      tailles_emballage_nulles: lines.filter((l: any) => !(l.pack_size > 0)).length,
      unites_tf_buddy: [...new Set(lines.map((l: any) => String(l.unit || '')))].slice(0, 12),
      commandes_en_cours: Array.isArray(d.orders) ? d.orders.length : null,
      semaines_de_volumes: Array.isArray(d.weeks) ? d.weeks.length : null,
    };
  }));

  const text = await page.locator('#ar-root').innerText().catch(() => '');
  say('titres', await page.locator('#ar-root h1, #ar-root h2, #ar-root h3').allInnerTexts().then(t => t.slice(0, 10)).catch(() => []));
  say('message_erreur_affiche', await page.locator('#ar-root .ar-empty, #ar-root [role="alert"]').allInnerTexts().then(t => t.map(s => s.slice(0, 160))).catch(() => []));
  say('lignes_affichees', await page.locator('#ar-root .ar-row').count());
  say('cles_non_traduites', [...new Set(text.match(/\bauto_[a-z_]+\b/g) || [])]);
  say('unites_polonaises_visibles', [...new Set(text.match(/\b(szt|opak|kpl|worek|rolka|but)\b\.?/gi) || [])]);
  say('debordement_1280', await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth));

  const open = page.locator('#ar-root [data-act="open"]').first();
  if (await open.count()) {
    await open.click();
    await page.waitForTimeout(400);
    say('detail_ouvert_avec_graphique', (await page.locator('#ar-root .is-open svg').count()) > 0);
  }
  say('onglet_menu_present', (await page.locator('a[href$="/material-orders/auto"]').count()) > 0);

  await page.setViewportSize({ width: 390, height: 844 });
  await page.waitForTimeout(400);
  say('debordement_390', await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth));

  say('erreurs_navigateur', [...new Set(errors)].slice(0, 15));
  say('requetes_en_erreur', [...new Set(failed)].slice(0, 15));
});
