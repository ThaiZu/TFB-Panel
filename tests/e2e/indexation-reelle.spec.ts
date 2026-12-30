import { test, expect } from '@playwright/test';

/**
 * Ce scénario ne fait que regarder : il ouvre la fenêtre d'indexation sur les vraies données
 * de l'environnement de test et rend compte de ce qu'elle montre. Il ne touche jamais au bouton
 * d'écriture, donc aucun prix n'est modifié.
 */

const dire = (ligne: string) => console.log(`REEL> ${ligne}`);

test.use({ viewport: { width: 1920, height: 1080 } });

test("Indexation des prix : la fenêtre sur les vraies données", async ({ page }, info) => {
  const login = process.env.PANEL_TEST_LOGIN;
  const password = process.env.PANEL_TEST_PASSWORD;
  if (!login || !password) { throw new Error('Ustaw PANEL_TEST_LOGIN i PANEL_TEST_PASSWORD.'); }

  const erreurs: string[] = [];
  const consoles: string[] = [];
  page.on('pageerror', (e) => erreurs.push(e.message));
  page.on('console', (m) => { if (m.type() === 'error') { consoles.push(m.text()); } });

  await page.goto('./');
  const champLogin = page.getByRole('textbox', { name: 'Login', exact: true });
  await champLogin.fill(login);
  await page.getByRole('textbox', { name: 'Password', exact: true }).fill(password);
  await page.getByRole('button', { name: 'Log in', exact: true }).click();
  await expect(champLogin).toBeHidden();

  await page.goto('./products/price-list');
  await page.waitForLoadState('networkidle');

  const neuf = await page.locator('#sd').count();
  const classique = await page.locator('#priceIndexationModal').count();
  dire(`écran servi : ${neuf ? 'tableau de bord (products.js)' : classique ? 'classique (manage.twig)' : 'ni l’un ni l’autre'}`);
  await info.attach('ecran-tarifs.png', { body: await page.screenshot({ fullPage: false }), contentType: 'image/png' });
  expect(neuf, "l'écran du tableau de bord doit être servi").toBeGreaterThan(0);

  const bouton = page.locator('[data-act=indexer]');
  dire(`bouton « Indexer les prix… » présent : ${await bouton.count() > 0}`);
  await expect(bouton).toBeVisible();
  await bouton.click();
  await page.waitForSelector('.pdt-ix');

  const lignes = page.locator('.pdt-ix tbody tr:not(.pdt-ix-d)');
  const n = await lignes.count();
  const resume = (await page.locator('.pdt-ix-fen .cai-res').first().innerText()).replace(/\s+/g, ' ').trim();
  dire(`lignes dans la fenêtre : ${n}`);
  dire(`résumé : ${resume}`);

  const jauges = page.locator('.pdt-ix-g[title]');
  const titres = await jauges.evaluateAll((els) => els.map((e) => e.getAttribute('title') || ''));
  const autres = titres.map((t) => Number((t.match(/et (\d+) autres/) || [])[1] || 0));
  const avecReleves = titres.length;
  const maxAutres = autres.length ? Math.max(...autres) : 0;
  dire(`produits avec des relevés de concurrence : ${avecReleves} sur ${n}`);
  dire(`produits à plus de huit relevés : ${autres.filter((v) => v > 0).length} ; le plus fourni en a ${8 + maxAutres}`);

  // Le plafond à la médiane : c'est le cas que le dernier correctif change.
  await page.selectOption('[data-champ=ix-plaf]', 'med');
  await page.waitForTimeout(400);
  const resumeMed = (await page.locator('.pdt-ix-fen .cai-res').first().innerText()).replace(/\s+/g, ' ').trim();
  dire(`résumé avec plafond médiane : ${resumeMed}`);
  const plafonnes = await page.locator('.pdt-ix tbody tr', { hasText: 'plafonné marché' }).count();
  dire(`lignes plafonnées par le marché : ${plafonnes}`);

  await info.attach('fenetre-1920.png', { body: await page.screenshot(), contentType: 'image/png' });
  await page.setViewportSize({ width: 760, height: 900 });
  await page.waitForTimeout(300);
  await info.attach('fenetre-760.png', { body: await page.screenshot(), contentType: 'image/png' });
  await page.setViewportSize({ width: 1920, height: 1080 });

  dire(`exceptions JS : ${erreurs.length ? erreurs.join(' ;; ') : 'aucune'}`);
  dire(`messages d'erreur en console : ${consoles.length ? consoles.join(' ;; ') : 'aucun'}`);
  expect(n, 'la fenêtre doit lister au moins un prix').toBeGreaterThan(0);
  expect(erreurs, 'aucune exception JS').toEqual([]);

  // Rien n'est écrit : le bouton d'écriture n'est jamais cliqué.
  await page.locator('[data-act=fermer]').first().click();
});
