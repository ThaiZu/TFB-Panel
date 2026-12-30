// Réglages › Pied des e-mails (/settings/email-footer), then the e-mail written in the mailbox: the Panel's own routes, controllers and views
// (tests/fixtures/mailbox-panel.php), Dovecot and tests/fixtures/smtp-server.php. TF Buddy's answers are examples; no e-mail leaves this machine.
// Needs: apt-get install dovecot-imapd, to be run as root, and composer install in public/.
// Run: node tests/browser/email-footer.cjs   (SHOTS=<folder> keeps the pictures; PHOTOS=<a.jpg>,<b.jpg> are those of the two products)
// --fake-imap uses the fixture mailbox with the same local SMTP capture, without Dovecot or a privileged account.
const fakeImap = process.argv.includes('--fake-imap');
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..'), dir = fs.mkdtempSync(path.join(os.tmpdir(), 'panel-footer-')), running = [];
fs.chmodSync(dir, 0o755);
const start = (command, args, options) => { const p = spawn(command, args, Object.assign({ cwd: root, stdio: ['ignore', 'pipe', 'pipe'] }, options)); p.log = ''; for (const s of [p.stdout, p.stderr]) { s.on('data', d => { p.log += d; }); } running.push(p); return p; };
const free = () => new Promise(done => { const s = net.createServer().listen(0, '127.0.0.1', () => { const { port } = s.address(); s.close(() => done(port)); }); });
const ready = async port => { for (let i = 0; i < 100; i++) { if (await new Promise(done => { const c = net.connect(port, '127.0.0.1', () => { c.destroy(); done(true); }); c.on('error', () => done(false)); })) { return; } await new Promise(r => setTimeout(r, 50)); } throw new Error('No server on ' + port); };
let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

async function servers() {
    const imap = await free(), web = await free();
    const box = path.join(dir, 'mail/halle@example.be');
    for (const d of ['cur', 'new', 'tmp', '.Sent/cur', '.Sent/new', '.Sent/tmp']) { fs.mkdirSync(path.join(box, d), { recursive: true }); }
    fs.writeFileSync(path.join(box, '.Sent/maildirfolder'), '');
    fs.writeFileSync(path.join(box, 'new/1700000000.M1.test'), `From: Els <els@example.be>\r\nTo: halle@example.be\r\nSubject: Taart\r\nDate: ${new Date().toUTCString()}\r\nMessage-ID: <1@test>\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nGoedendag,\r\n\r\nGraag een taart voor zaterdag.\r\n\r\nGroeten,\r\nEls\r\n`);
    if (!fakeImap) {
        const nobody = +execFileSync('id', ['-u', 'nobody']), group = +execFileSync('id', ['-g', 'nobody']);
        execFileSync('chown', ['-R', `${nobody}:${group}`, path.join(dir, 'mail')]);
        fs.writeFileSync(path.join(dir, 'dovecot.conf'), `protocols = imap
listen = 127.0.0.1
base_dir = ${dir}/run
state_dir = ${dir}/state
log_path = ${dir}/dovecot.log
ssl = no
disable_plaintext_auth = no
mail_location = maildir:${dir}/mail/%u
first_valid_uid = 1
passdb {
  driver = static
  args = password=right
}
userdb {
  driver = static
  args = uid=${nobody} gid=${group} home=${dir}/mail/%u
}
namespace inbox {
  inbox = yes
  separator = .
  prefix = INBOX.
  mailbox Sent {
    special_use = \\Sent
    auto = subscribe
  }
}
service imap-login {
  inet_listener imap {
    address = 127.0.0.1
    port = ${imap}
  }
  inet_listener imaps {
    port = 0
  }
}
`);
        start('dovecot', ['-F', '-c', path.join(dir, 'dovecot.conf')]); await ready(imap);
    }
    fs.mkdirSync(path.join(dir, 'sent')); fs.mkdirSync(path.join(dir, 'footers'), { mode: 0o700 });
    const smtp = start('php', ['tests/fixtures/smtp-server.php', '0', 'ok', path.join(dir, 'sent')]); while (!/^\d+\n/.test(smtp.log)) { await new Promise(r => setTimeout(r, 20)); }
    start('php', ['-S', '127.0.0.1:' + web, '-t', 'public', 'tests/fixtures/mailbox-panel.php'], { env: Object.assign({}, process.env, { MAILBOX_FAKE_IMAP: fakeImap ? '1' : '0', PANEL_NEW_DASHBOARD: '1', MAILBOX_RUN: path.basename(dir),
        PANEL_MAILBOX_IMAP: `127.0.0.1:${imap}:aucune`, PANEL_MAILBOX_SMTP: `127.0.0.1:${smtp.log.split('\n')[0]}:aucune`, PANEL_MAILBOX_KEY: require('node:crypto').randomBytes(32).toString('base64'), PANEL_FOOTER_FOLDER: path.join(dir, 'footers') }) });
    await ready(web);
    return `http://localhost:${web}/panel`;
}

(async () => {
    const at = await servers(), browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const context = await browser.newContext({ viewport: { width: 1920, height: 1080 }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, locale: 'fr-BE', timezoneId: 'Europe/Brussels' }), page = await context.newPage(), errors = [], P = 'reglages.promos.';
        page.setDefaultTimeout(8000);
        page.on('pageerror', e => errors.push(e.message));
        page.on('console', m => { if (m.type() === 'error' && /shop-dashboard|about:srcdoc/.test(m.location().url) && !/status of 422/.test(m.text())) { errors.push(m.text() + ' ' + m.location().url); } });
        await context.route(u => !['localhost', '127.0.0.1'].includes(u.hostname), r => r.fulfill({ contentType: 'text/html', body: '' }));
        // The photos of the webshop: the Panel fetches them from outside.
        const files = (process.env.PHOTOS || '').split(','), own = path.join(root, 'public/assets/images/shop-logos/3-print.jpg');
        await context.route('**/offres-client/photo?**', r => r.fulfill({ contentType: 'image/jpeg', body: fs.readFileSync(files[/products%2F42/.test(r.request().url()) ? 1 : 0] || own) }));
        const shot = async (name, full = true) => { if (process.env.SHOTS) { await page.waitForTimeout(900); await page.screenshot({ path: path.join(process.env.SHOTS, `footer-${name}.png`), fullPage: full }); } };
        const flat = () => page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        const foot = page.frameLocator('.pe-cadre iframe'), shows = text => foot.getByText(text, { exact: false }).first().waitFor();
        const letters = () => fs.readdirSync(path.join(dir, 'sent')).sort().map(f => fs.readFileSync(path.join(dir, 'sent', f), 'utf8'));
        const parts = raw => [...raw.matchAll(/Content-Type: (text\/\w+); charset=UTF-8\r?\nContent-Transfer-Encoding: base64\r?\n\r?\n([A-Za-z0-9+/=\r\n]+)/g)].map(m => Buffer.from(m[2], 'base64').toString());

        // 1. A new footer: everything comes from what TF Buddy knows.
        await page.goto(at + '/settings/email-footer'); await page.waitForSelector('.pe');
        equal(await page.locator('.page-tabs__tab.is-on').innerText(), 'Pied des e-mails', 'Its own tab');
        equal(await page.$$eval('.pe-l input[type=text]', L => L.map(i => i.value)), ['Julie Martin', 'Responsable du magasin', 'L’équipe Atelier by Max - Halle', 'Atelier by Max - Halle', 'Rue du Four 1, 1500 Halle', '02 123 45 67', 'halle@example.be', '7:00 – 19:00', 'SRL EXEMPLE · BE0123456789', '', '', ''], 'Filled in from the records');
        await shows('Julie Martin'); await shows('Ouvert de 7:00 à 19:00');
        equal(await page.$$eval('[data-on^="enabled."]', rows => rows.map(i => [i.disabled, i.checked])), Array(4).fill([false, false]), 'Four opt-in channels');
        await page.check('[data-on="enabled.confirmations"]');
        await page.check('[data-on="enabled.invoices"]');
        // 2. The two promotions.
        await page.waitForSelector('[data-produit=ruby] option[value="42"]', { state: 'attached' });
        equal(await page.$$eval('[data-produit=apricot] option', L => L.map(o => o.textContent)), ['Choisir…', 'Plateau mini sandwiches'], 'Apricot: what is delivered to offices');
        await page.selectOption('[data-produit=ruby]', '41'); await page.waitForSelector('.pe-p:nth-child(1) .pe-ph img');
        await page.selectOption('[data-produit=apricot]', '42'); await page.waitForSelector('.pe-p:nth-child(2) .pe-ph img');
        equal([await page.inputValue(`[data-p="${P}ruby.titre.fr"]`), await page.inputValue(`[data-p="${P}ruby.texte.fr"]`), await page.inputValue(`[data-p="${P}apricot.bouton.fr"]`)], ['Galette Frangipane', 'Tout frais, à emporter au magasin. 24,90 €', 'Je commande au bureau'], 'A product brings its texts');
        await page.fill(`[data-p="${P}ruby.titre.fr"]`, 'La galette des rois est arrivée'); await shows('La galette des rois est arrivée');
        await page.fill(`[data-p="${P}ruby.au"]`, '2030-01-31');
        equal(await foot.locator('a', { hasText: 'Je commande' }).evaluateAll(L => L.map(a => a.getAttribute('href'))), ['https://webshop.atelierby.be/?shop=3&open=product&product=41', 'https://webshop.atelierby.be/landing/livraison-bureau.html?shop=3&lang=fr'], 'Ruby to the website, Apricot to Office');
        equal(await foot.locator('.pied-c').evaluateAll(L => new Set(L.map(c => Math.round(c.getBoundingClientRect().top) + '/' + Math.round(c.getBoundingClientRect().width))).size), 1, 'Two equal cards side by side');
        check(await foot.locator('.pied-c').evaluateAll(([a, b]) => b.getBoundingClientRect().left - a.getBoundingClientRect().right >= 12), 'with air between them');
        equal(await foot.locator('.pied-bt').evaluateAll(L => new Set(L.map(c => Math.round(c.getBoundingClientRect().bottom))).size), 1, 'Their buttons on one line');
        check(await foot.locator('.pied-ph img').first().evaluate(i => i.complete && i.naturalWidth === 580 && i.naturalHeight === 340), 'The photo, in its frame');
        await page.fill('[data-p="reglages.liens.instagram.url"]', 'www.instagram.com/atelier'); check(await page.isChecked('[data-on="reglages.liens.instagram.on"]'), 'A link typed is a link shown'); await shows('Instagram');
        await page.fill('[data-p="reglages.textes.telephone"]', '02 000 00 00'); await page.keyboard.press('Tab'); await shows('02 000 00 00');
        await page.click('[data-pe=retablir][data-v="reglages.textes.telephone"]'); equal(await page.inputValue('[data-p="reglages.textes.telephone"]'), '02 123 45 67', '« Rétablir » goes back to the record');
        equal(await flat(), 0, 'Nothing wider than the page'); await page.evaluate(() => window.scrollTo(0, 0)); await shot('1920');
        // 3. In Dutch, and on a phone.
        await page.click('.pe-g [data-pe=langue][data-v=nl]'); await shows('Ik bestel op kantoor'); await shows('Open van 7:00 tot 19:00');
        equal([await page.inputValue(`[data-p="${P}ruby.titre.nl"]`), await page.inputValue('[data-p="reglages.equipe.nl"]')], ['Frangipanetaart', 'Het team van Atelier by Max - Halle'], 'The fields follow the language');
        await page.click('[data-pe=ecran][data-v="1"]'); await shows('Ik bestel op kantoor'); await page.waitForTimeout(300);
        const [a, b] = await foot.locator('.pied-c').evaluateAll(L => L.map(c => { const r = c.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.top), Math.round(r.bottom)]; }));
        check(a[0] === b[0] && b[1] >= a[2], 'One card under the other'); check(await foot.locator('body').evaluate(e => e.scrollWidth <= innerWidth), 'within the phone');
        await page.evaluate(() => window.scrollTo(0, 0)); await shot('telephone');
        // 4. Refused, then kept.
        const social = '[data-p="reglages.liens.instagram.url"]', longUrl = 'https://example.org/' + 'a'.repeat(381);
        await page.fill(social, longUrl);
        equal(await page.inputValue(social), longUrl, 'Pasting an overlong URL never silently changes its destination');
        await page.click('[data-pe=garder]'); await page.waitForSelector('.pe-pied .cai-ko');
        check((await page.innerText('.pe-pied .cai-msg')).includes('Instagram'), 'Invalid URL identified before upload');
        await page.fill(social, 'www.instagram.com/atelier');
        await page.fill(`[data-p="${P}ruby.titre.nl"]`, ''); await page.click('[data-pe=garder]'); await page.waitForSelector('.pe-pied .cai-ko');
        equal(await page.innerText('.pe-pied .cai-msg'), 'Ruby : il manque le titre en néerlandais.', 'What is missing is said');
        await page.fill(`[data-p="${P}ruby.titre.nl"]`, 'De driekoningentaart is er'); await page.click('[data-pe=garder]'); await page.waitForSelector('.pe-pied .cai-ok');
        check(await page.isDisabled('[data-pe=garder]'), 'Nothing left to save'); equal(fs.readdirSync(path.join(dir, 'footers/3')).sort(), ['.save.lock', 'settings.json'], 'No local image copies');
        await page.reload(); await page.waitForSelector('.pe-ph img');
        equal(await page.$$eval('[data-on^="enabled."]', rows => rows.map(i => i.checked)), [true,false,true,false], 'Independent channels survive reload');
        equal(await page.locator('.pe-ph img').count(), 2, 'Both shared images are restored');
        await page.click('[data-pe=essai]'); await page.waitForSelector('.pe-pied .cai-ko'); equal(await page.innerText('.pe-pied .cai-msg'), 'Ouvrez d’abord votre boîte dans « Boîte mail ».', 'A test needs the mailbox');
        await page.setInputFiles('[data-image=logo]', path.join(root, 'public/assets/images/shop-logos/5.png')); await page.waitForSelector('[data-pe=logo]'); await page.click('[data-pe=logo]'); check(await page.isDisabled('[data-pe=garder]'), 'Another logo, taken back');

        // 5. The mailbox: the footer follows the language of the e-mail.
        await page.goto(at + '/mailbox'); await page.fill('[name=motDePasse]', 'right'); await page.keyboard.press('Enter'); await page.click('.bal-ligne'); await page.click('[data-bal=repondre]');
        equal(await page.inputValue('[name=pied]'), 'nl', 'An e-mail in Dutch is answered in Dutch');
        await page.locator('[name=texte]').evaluate(t => t.setSelectionRange(0, 0)); await page.locator('[name=texte]').pressSequentially('Dag Els,\n\nGraag gedaan, tot zaterdag!\n\nMet vriendelijke groeten,\nAtelier by Max - Halle');
        await shot('reponse', false); await page.click('.bal-envoi [type=submit]'); await page.waitForFunction(() => /envoyé/.test((document.querySelector('.bal-note') || {}).textContent));
        let [text, html] = parts(letters()[0]);
        check(/^Dag Els,\r\n\r\nGraag gedaan, tot zaterdag!\r\n\r\nMet vriendelijke groeten,\r\n\r\nJulie Martin\r\nResponsable du magasin\r\n\r\nAtelier by Max[^]*SRL EXEMPLE[^]*De driekoningentaart is er[^]*Le .*Els a écrit :\r\n> Goedendag/.test(text), 'Text, signature, footer, quotation: ' + text);
        check(html.indexOf('Julie Martin') < html.indexOf('SRL EXEMPLE') && html.indexOf('SRL EXEMPLE') < html.indexOf('De driekoningentaart') && html.indexOf('De driekoningentaart') < html.indexOf('<blockquote'), 'The same order in the page'); check(/Content-ID: <pied-ruby@/.test(letters()[0]), 'With its photos');
        // Written in French, then without footer.
        await page.click('[data-bal=ecrire]'); await page.fill('[name=a]', 'marc@example.be'); await page.fill('[name=texte]', 'Bonjour Marc,\n\nMerci pour votre commande.'); equal(await page.inputValue('[name=pied]'), 'fr', 'An e-mail in French');
        await page.selectOption('[name=pied]', ''); await page.fill('[name=texte]', 'Bonjour Marc,\n\nMerci pour votre commande, à demain.'); equal(await page.inputValue('[name=pied]'), '', 'A choice stays');
        await page.click('.bal-envoi [type=submit]'); await page.waitForFunction(() => !document.querySelector('.bal-ecrire')); [text] = parts(letters()[1]);
        equal(text, 'Bonjour Marc,\r\n\r\nMerci pour votre commande, à demain.', 'Without footer: only what was typed');
        // 6. The test e-mail, now that the mailbox is open.
        await page.goto(at + '/settings/email-footer'); await page.waitForSelector('[data-pe=essai]'); await page.click('[data-pe=essai]'); await page.waitForSelector('.pe-pied .cai-ok');
        equal(await page.innerText('.pe-pied .cai-msg'), 'E-mail de test envoyé à halle@example.be.', 'Said where it went'); check(/^Bonjour,[^]*La galette des rois est arrivée/.test(parts(letters()[2])[0]), 'The test carries the footer');
        await page.goto(at + '/mailbox'); await page.click('button:has-text("Envoyés")'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 3);
        equal(await page.locator('.bal-ligne svg').count(), 0, 'No paper clip: nothing is attached');
        if (process.env.SHOTS) {
            fs.writeFileSync(path.join(process.env.SHOTS, 'test.eml'), letters()[2]);
            await page.click('.bal-ligne'); await page.setViewportSize({ width: 1920, height: 1300 }); await shot('recu', false);
        }
        // Restore the logo and remove a single promotion without affecting the other.
        await page.goto(at + '/settings/email-footer'); await page.waitForSelector('.pe-ph img');
        await page.setInputFiles('[data-image=logo]', own);
        await page.waitForSelector('[data-pe=logo]');
        await page.click('[data-pe=garder]'); await page.waitForSelector('.pe-pied .cai-ok');
        await page.reload(); await page.waitForSelector('[data-pe=logo]');
        await page.click('[data-pe=retirer][data-v=ruby]');
        await page.click('[data-pe=logo]');
        await page.click('[data-pe=garder]'); await page.waitForSelector('.pe-pied .cai-ok');
        await page.reload(); await page.waitForSelector('.pe-ph img');
        equal(await page.locator('.pe-ph img').count(), 1, 'Only the other promotion remains');
        equal(await page.locator('[data-pe=logo]').count(), 0, 'Bundled logo restored');
        // 7. Narrower.
        for (const [w, h] of [[1280, 800], [820, 1180], [390, 844]]) { await page.setViewportSize({ width: w, height: h }); await page.goto(at + '/settings/email-footer'); await page.waitForSelector('.pe-cadre iframe'); await shows('Julie Martin'); equal(await flat(), 0, 'Nothing wider than ' + w); await shot(String(w)); }
        equal(errors, [], 'No error');
        console.log(`Footer of the e-mails: OK (${checks} checks)`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); for (const p of running) { const said = p.log.split('\n').filter(l => l && !/(Accepted|Closing|started)$/.test(l)).slice(-12).join('\n'); if (said) { console.error(said); } } process.exitCode = 1; })
    .finally(() => { for (const p of running) { p.kill(); } setTimeout(() => fs.rmSync(dir, { recursive: true, force: true }), 300); });
