// Runs the actual B2B edit and save handlers in Chromium, with an isolated API fixture.
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || '/opt/codex/cua_node/lib/node_modules/playwright-core');
const fs = require('fs');
const source = fs.readFileSync(require('path').join(__dirname, '../../views/b2b/clients/index.twig'), 'utf8');
const edit = source.slice(source.indexOf('function openInfoEdit(client)'), source.indexOf('async function loadViesIntoEdit()'));
const saveStart = source.indexOf("document.getElementById('cl-info-save-btn').addEventListener");
const save = source.slice(saveStart, source.indexOf("document.getElementById('cl-info-edit-cancel-btn').addEventListener", saveStart));
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', args: ['--no-sandbox'] });
  try {
    const page = await browser.newPage();
    await page.setContent('<div id="cl-info-slider-body"></div><div id="cl-info-feedback"></div><div id="cl-info-slider-name"></div><button id="cl-info-save-btn">Save</button>');
    await page.addScriptTag({ content: `
      const T = new Proxy({}, {get: (_, k) => String(k)});
      let infoEditState, infoViesData, infoSliderMode, infoSliderId = 42;
      let allClients = [{id:42, personal_discount_percent:12.5}];
      const VIES_FIELDS = [], writes = [];
      function escHtml(s) { return String(s ?? '').replaceAll('&','&amp;').replaceAll('"','&quot;').replaceAll('<','&lt;'); }
      function _setInfoFooter() {} function renderInfoView() {} function updateIncompleteBanner() {} function renderTable() {}
      async function api(path, options) { writes.push({path, ...options}); return {success:true}; }
      ${edit}\n${save}
      openInfoEdit(allClients[0]);
    ` });
    const input = page.locator('#cl-edit-discount');
    if (await input.inputValue() !== '12.5') throw Error('Existing shop discount not loaded');
    for (const value of ['-1', '101', '', '1.234']) {
      await input.fill(value); await page.locator('#cl-info-save-btn').click();
      if (await page.evaluate(() => writes.length)) throw Error('Invalid discount sent: ' + value);
    }
    await input.fill('7.25'); await page.locator('#cl-info-save-btn').click();
    if (!await page.evaluate(() => writes[0].data.personal_discount_percent === 7.25 && allClients[0].personal_discount_percent === 7.25)) throw Error('Decimal discount not saved');
    await input.fill('0'); await page.locator('#cl-info-save-btn').click();
    if (!await page.evaluate(() => writes[1].data.personal_discount_percent === 0)) throw Error('Zero must remove discount');
    await page.evaluate(() => openInfoEdit({id:42,personal_discount_percent:30}));
    if (await input.inputValue() !== '30') throw Error('Reopening another shop must replace edit state');
    console.log('PASS: shop discount loading, decimal save, zero, invalid range/empty/precision, reopening');
  } finally { await browser.close(); }
})().catch(e => { console.error(e); process.exitCode = 1; });
