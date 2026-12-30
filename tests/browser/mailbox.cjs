// The mailbox of the shop (/mailbox) against a real mail server on this machine: Dovecot for reading, tests/fixtures/smtp-server.php
// for sending, the Panel's own routes, controllers and views; TF Buddy's answers are examples (tests/fixtures/mailbox-panel.php).
// Needs: apt-get install dovecot-imapd, to be run as root, and composer install in public/. No e-mail leaves this machine.
// Run: node tests/browser/mailbox.cjs   (SHOTS=<folder> keeps the pictures; ONLY=hostile,two,drafts,late,settings,service,sorting,selection,mishaps,carnet runs these alone)
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const http = require('node:http');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const assert = require('node:assert/strict');

const root = path.resolve(__dirname, '../..');
const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'panel-mailbox-'));
fs.chmodSync(dir, 0o755);
const running = [];
const start = (command, args, options) => { const p = spawn(command, args, Object.assign({ cwd: root, stdio: ['ignore', 'pipe', 'pipe'] }, options)); p.log = ''; for (const s of [p.stdout, p.stderr]) { s.on('data', d => { p.log += d; }); } running.push(p); return p; };
const free = () => new Promise(done => { const s = net.createServer().listen(0, '127.0.0.1', () => { const { port } = s.address(); s.close(() => done(port)); }); });
const ready = async (port, p) => { for (let i = 0; i < 100; i++) { const ok = await new Promise(done => { const c = net.connect(port, '127.0.0.1', () => { c.destroy(); done(true); }); c.on('error', () => done(false)); }); if (ok) { return; } await new Promise(r => setTimeout(r, 50)); } throw new Error('Not started: ' + p.log); };

const PASSWORD = 'right';
const mail = (from, subject, body, more = '') => `From: ${from}\r\nTo: Atelier Halle <halle@example.be>\r\nSubject: ${subject}\r\nDate: ${new Date(Date.now() - (mail.age = (mail.age || 0) + 40 * 60000)).toUTCString()}\r\nMessage-ID: <m${mail.n = (mail.n || 0) + 1}@example.be>\r\n${more}\r\n${body}\r\n`;
const word = t => '=?UTF-8?B?' + Buffer.from(t).toString('base64') + '?=';
const PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNk+M9Qz0AEYBxVSF+FABJADveWkH6oAAAAAElFTkSuQmCC';
const LONG = 'Une très longue demande au sujet des petits-déjeuners de la semaine prochaine, des livraisons du mardi et du jeudi et de la facture du mois passé';
const INBOX = [
    mail('Sophie Lambert <sophie@example.be>', word('Gâteau pour 20 personnes samedi'), 'Bonjour,\r\n\r\nJe voudrais un gâteau aux fraises pour 20 personnes, samedi à 15 h.\r\nEst-ce possible ?\r\n\r\nMerci,\r\nSophie', 'Content-Type: text/plain; charset=UTF-8\r\n'),
    mail('Voisin SRL <bureau@example.be>', word('Petits-déjeuners pour une réunion'), '<html><head><script>document.title="hacked";parent.hacked=1</script></head><body onload="parent.hacked=1"><p>Bonjour,</p><p>Nous serons <b>12 personnes</b> mardi matin.</p><img src="http://outside.test/pixel.gif" width="1" height="1"><p><a href="https://outside.test/menu">Notre salle</a></p></body></html>', 'Content-Type: text/html; charset=UTF-8\r\n'),
    mail('Fournisseur <compta@example.be>', word('Votre facture de décembre'), `--B\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nLa facture est en pièce jointe.\r\n--B\r\nContent-Type: application/pdf; name="Facture.pdf"\r\nContent-Disposition: attachment; filename="Facture.pdf"\r\nContent-Transfer-Encoding: base64\r\n\r\n${Buffer.from('%PDF-1.4\n%%EOF').toString('base64')}\r\n--B--`, 'MIME-Version: 1.0\r\nContent-Type: multipart/mixed; boundary=B\r\n'),
    mail('client@example.be', word(LONG).replace(/(.{60})/g, '$1'), 'Voir l’objet.', 'Content-Type: text/plain; charset=UTF-8\r\n'),
    mail('Marie <marie@example.be>', '', `--R\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n<p>La photo :</p><img src="cid:photo">\r\n--R\r\nContent-Type: image/png\r\nContent-ID: <photo>\r\nContent-Transfer-Encoding: base64\r\n\r\n${PIXEL}\r\n--R--`, 'MIME-Version: 1.0\r\nContent-Type: multipart/related; boundary=R\r\n'),
    ...Array.from({ length: 50 }, (_, i) => mail('Newsletter <news@example.be>', 'Nouvelles ' + (50 - i), 'Bonjour.')),
];

// What a hostile e-mail asks for: SPY is a server on the name of the Panel, so it receives the session cookies of whoever may send them.
const HTML = 'Content-Type: text/html; charset=UTF-8\r\n';
const HOSTILE = [
    mail('Pirate <pirate@example.be>', 'Offre', '<style>html,body{height:100%}.x{height:100vh}</style><img src="http://localhost:SPY/Client/deleteClient/5"><img src="http://localhost:PANEL/panel/Auth/logout"><div style="background:url(http://localhost:SPY/css)">a</div><div class="x">b</div><p id="fin">fin</p>', HTML),
    mail('Pirate <pirate@example.be>', 'Photo', '<img src="http://127.0.0.1:SPY/photo.png"><p>fin</p>', HTML),
    mail('Newsletter <news@example.be>', 'Long', Array.from({ length: 1500 }, (_, i) => `<p>Ligne ${i}</p>`).join('\r\n') + '<p id="fin">fin</p>', HTML),
];

async function servers() {
    const asked = [], spy = http.createServer((q, a) => {
        asked.push({ url: q.url, cookie: q.headers.cookie || '' });
        if (q.url === '/photo.png') { a.writeHead(302, { Location: `http://localhost:${spy.address().port}/Auth/logout` }); }
        a.end();
    });
    await new Promise(done => spy.listen(0, '127.0.0.1', done)); running.push({ kill: () => spy.close(), log: '' });
    const web = await free(), nobody = +execFileSync('id', ['-u', 'nobody']), group = +execFileSync('id', ['-g', 'nobody']);
    const boxes = path.join(dir, 'mail');
    for (const box of ['halle', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k', 'l', 'm', 'n', 'o'].map(name => path.join(boxes, name + '@example.be'))) {
    const mails = path.basename(box)[0] === 'e' ? HOSTILE.map(m => m.replace(/SPY/g, spy.address().port).replace(/PANEL/g, web)) : INBOX;
    for (const d of ['', 'cur', 'new', 'tmp', '.Sent', '.Sent/cur', '.Sent/new', '.Sent/tmp', '.Trash', '.Trash/cur', '.Trash/new', '.Trash/tmp', ...({ c: ['.Drafts', '.Archive', '.Junk'], d: ['.Fournisseurs'] }[path.basename(box)[0]] || []).flatMap(f => ['', '/cur', '/new', '/tmp'].map(x => f + x))]) { fs.mkdirSync(path.join(box, d), { recursive: true }); }
    // The newest one is delivered last; the fifty old ones were read.
    mails.slice().reverse().forEach((raw, i) => {
        const file = path.join(box, i < 50 ? 'cur' : 'new', String(1700000000 + i) + '.M' + i + '.test' + (i < 50 ? ':2,S' : '')), came = new Date(raw.match(/^Date: (.+)$/m)[1]);
        fs.writeFileSync(file, raw); fs.utimesSync(file, came, came);
    });
    fs.writeFileSync(path.join(box, '.Sent/maildirfolder'), ''); fs.writeFileSync(path.join(box, '.Trash/maildirfolder'), '');
    }
    execFileSync('chown', ['-R', `${nobody}:${group}`, boxes]);
    const imap = await free();
    fs.writeFileSync(path.join(dir, 'dovecot.conf'), `
protocols = imap
listen = 127.0.0.1
base_dir = ${dir}/run
state_dir = ${dir}/state
log_path = ${dir}/dovecot.log
ssl = no
disable_plaintext_auth = no
auth_failure_delay = 0
mail_location = maildir:${boxes}/%u
first_valid_uid = 1
passdb {
  driver = static
  args = password=${PASSWORD}
}
userdb {
  driver = static
  args = uid=${nobody} gid=${group} home=${boxes}/%u
}
namespace inbox {
  inbox = yes
  separator = .
  prefix = INBOX.
  mailbox Sent {
    special_use = \\Sent
    auto = subscribe
  }
  mailbox Trash {
    special_use = \\Trash
    auto = subscribe
  }
}
# After a wrong password Dovecot makes the whole address wait 2, 4, 8 s: here all the scenarios share one address.
service anvil {
  unix_listener anvil-auth-penalty {
    mode = 0
  }
}
service imap-login {
  chroot =
  inet_listener imap {
    port = ${imap}
  }
  inet_listener imaps {
    port = 0
  }
}
`);
    await ready(imap, start('dovecot', ['-F', '-c', path.join(dir, 'dovecot.conf')]));
    const smtp = async (mode, to = 'sent') => { const p = start('php', ['tests/fixtures/smtp-server.php', '0', mode, path.join(dir, to)]); while (!/^\d+\n/.test(p.log)) { await new Promise(r => setTimeout(r, 20)); } return +p.log.split('\n')[0]; };
    for (const d of ['sent', 'other', 'own']) { fs.mkdirSync(path.join(dir, d)); }
    const [good, silent, other, own] = [await smtp('ok'), await smtp('drop'), await smtp('ok', 'other'), await smtp('ok', 'own')];
    const key = require('node:crypto').randomBytes(32).toString('base64');
    const panel = async (port, env) => { await ready(port, start('php', ['-S', '127.0.0.1:' + port, '-t', 'public', 'tests/fixtures/mailbox-panel.php'],
        { env: Object.assign({}, process.env, { PHP_CLI_SERVER_WORKERS: '6', PANEL_NEW_DASHBOARD: '1', MAILBOX_RUN: path.basename(dir), PANEL_MAILBOX_IMAP: `127.0.0.1:${imap}:aucune` }, env) })); return `http://localhost:${port}/panel/mailbox`; };
    return { asked, own: await panel(await free(), { PANEL_MAILBOX_KEY: key, PANEL_MAILBOX_SMTP: `127.0.0.1:${own}:aucune` }), other: await panel(await free(), { PANEL_MAILBOX_KEY: key, PANEL_MAILBOX_SMTP: `127.0.0.1:${other}:aucune` }),
        url: await panel(web, { PANEL_MAILBOX_KEY: key, PANEL_MAILBOX_SMTP: `127.0.0.1:${good}:aucune` }), silent: await panel(await free(), { PANEL_MAILBOX_KEY: key, PANEL_MAILBOX_SMTP: `127.0.0.1:${silent}:aucune` }),
        preview: await panel(await free(), { PANEL_MAILBOX_KEY: '', PANEL_MAILBOX_SMTP: '127.0.0.1:1:aucune' }) };
}

let checks = 0;
const check = (ok, text) => { assert.ok(ok, text); checks++; };
const equal = (a, b, text) => { assert.deepEqual(a, b, text); checks++; };

(async () => {
    const at = await servers(), browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'] });
    try {
        const open = async (url, width, height) => {
            const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: process.env.SHOTS ? 2 : 1, locale: 'fr-BE', timezoneId: 'Europe/Brussels' }), page = await context.newPage(), errors = [], outside = [];
            page.setDefaultTimeout(8000); context.setDefaultTimeout(8000);
            page.on('pageerror', e => errors.push(e.message));
            // The other calls of the menu (notifications, invoices to pay…) are not part of this server.
            page.on('console', m => { if (m.type() === 'error' && (/shop-dashboard|about:srcdoc/.test(m.location().url) || /Content Security/.test(m.text())) && !/status of (401|422|504)|outside\.test/.test(m.text())) { errors.push(m.text() + ' ' + m.location().url); } });
            await context.route(u => !['localhost', '127.0.0.1'].includes(u.hostname), r => { if (!/^fonts\./.test(new URL(r.request().url()).hostname)) { outside.push(r.request().url()); } return r.fulfill({ contentType: 'text/html', body: '' }); });
            const shot = async name => { if (process.env.SHOTS) { await page.waitForTimeout(250); await page.screenshot({ path: path.join(process.env.SHOTS, `mailbox-${width}-${name}.png`) }); } };
            await page.goto(url);
            return { context, page, errors, outside, shot };
        };
        const flat = page => page.evaluate(() => document.documentElement.scrollWidth - innerWidth);
        const enter = async (page, address) => { if (address) { await page.fill('[name=adresse]', address + '@example.be'); } await page.fill('[name=motDePasse]', PASSWORD); await page.click('text="Ouvrir"'); await page.waitForSelector('.bal-ligne'); };
        const focus = page => page.evaluate(() => { const e = document.activeElement; return e.name || e.dataset.uid || e.dataset.bal || e.dataset.choix || e.tagName; });
        const left = (page, sel) => page.locator(sel).first().evaluate(e => Math.round(e.getBoundingClientRect().left));
        const letters = (d = 'sent') => fs.readdirSync(path.join(dir, d)).sort().map(f => fs.readFileSync(path.join(dir, d, f), 'utf8'));
        /** An answer of the Panel that takes its time. */
        const slow = (page, end, ms) => page.route(u => u.pathname.endsWith('/boite/' + end), async route => { await new Promise(r => setTimeout(r, ms)); await route.continue().catch(() => {}); });
        const note = page => page.waitForFunction(() => (document.querySelector('.bal-note') || { textContent: '' }).textContent !== '').then(() => page.innerText('.bal-note'));

        const preview = async (width, height) => {
            const p = await open(at.preview, width, height); await p.page.waitForSelector('.sd-soon-card');
            check(await p.page.locator('.sd-soon-card').isVisible(), 'Without a key: the preview'); await p.shot('avant'); await p.context.close();
        };
        const wide = async () => {

        // 1. The password.
        const { context, page, errors, outside, shot } = await open(at.url, 1920, 1080);
        await page.waitForSelector('.bal-porte'); await shot('ouvrir');
        equal(await page.inputValue('[name=adresse]'), 'halle@example.be', 'The address of the shop is filled in');
        equal(await focus(page), 'motDePasse', 'The cursor is in the password');
        await page.fill('[name=motDePasse]', 'false'); await page.keyboard.press('Enter');
        await page.waitForFunction(() => document.querySelector('.bal-porte .error').textContent !== '');
        equal(await page.innerText('.bal-porte .error'), 'Adresse ou mot de passe refusé par le serveur mail.', 'A wrong password is said');
        equal([await page.inputValue('[name=motDePasse]'), await focus(page)], ['', 'motDePasse'], 'and typed again');
        check(/^Réponse du serveur : « .+ »$/.test(await page.innerText('.bal-porte .bal-serveur')), 'With the words of the mail server');
        await page.fill('[name=motDePasse]', 'seen'); await page.click('text="Voir"'); equal([await page.getAttribute('[name=motDePasse]', 'type'), await page.inputValue('[name=motDePasse]'), await focus(page)], ['text', 'seen', 'motDePasse'], 'What is typed can be checked');
        await page.click('text="Masquer"'); equal(await page.getAttribute('[name=motDePasse]', 'type'), 'password', 'and hidden again');
        await enter(page); equal(await focus(page), await page.getAttribute('.bal-ligne', 'data-uid'), 'The cursor is on the first e-mail');
        const cookie = (await context.cookies()).find(c => c.name === '__Secure-panel_mailbox') || (await context.cookies(at.url.replace('/mailbox', '/ajax/shop-dashboard/dashboard/boite'))).find(c => c.name === '__Secure-panel_mailbox');
        check(cookie && cookie.httpOnly && cookie.secure && cookie.sameSite === 'Strict' && cookie.path.endsWith('/dashboard/boite') && !decodeURIComponent(cookie.value).includes(PASSWORD), 'The cookie is sealed and out of reach of the page: ' + JSON.stringify(cookie && Object.assign({}, cookie, { value: '…' })));

        // 2. The list.
        const lines = () => page.locator('.bal-ligne').count();
        equal(await page.locator('.bal-dossiers button').evaluateAll(L => L.map(b => b.querySelector('span').textContent)), ['Réception', 'Envoyés', 'Corbeille'], 'The folders');
        check((await page.innerText('.bal-dossiers .is-on')).startsWith('Réception') && (await page.innerText('.bal-dossiers .is-on')).includes('5'), 'Five unread');
        equal(await lines(), 50, 'Fifty e-mails on a page'); equal(await left(page, '.bal-lignes li'), await left(page, '.bal-lignes'), 'The lines start at the edge of the list');
        check(await page.evaluate(() => { const box = s => document.querySelector(s).getBoundingClientRect(), a = box('.bal-tete .btn--primary'), b = box('.bal-dossiers'); return Math.abs((a.top + a.bottom - b.top - b.bottom) / 2) < 2 && b.left > a.right && document.querySelectorAll('.bal-dossiers button>svg').length === 3; }), 'The folders are a menu beside « Écrire », each with its picture');
        equal(await page.locator('.bal-dossiers .is-on').evaluate(e => getComputedStyle(e).backgroundColor), 'rgb(242, 201, 160)', 'The same menu as the one of the orders');
        check((await page.innerText('.bal-ligne >> nth=0')).includes('Gâteau pour 20 personnes samedi'), 'The latest first');
        check((await page.innerText('.bal-ligne >> nth=4')).includes('(sans objet)'), 'An e-mail without a subject has a line');
        equal(await page.locator('.bal-ligne >> nth=2').locator('svg').count(), 1, 'An attachment shows in the list');
        await page.click('text="Suivants ›"'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 5); await page.click('text="‹ Précédents"'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50);
        checks++;

        // 3. Reading, with the keyboard.
        await page.focus('.bal-ligne'); await page.keyboard.press('ArrowDown'); await page.keyboard.press('ArrowUp'); await page.keyboard.press('Enter');
        await page.waitForSelector('.bal-texte'); await shot('lire');
        check((await page.innerText('.bal-texte')).includes('gâteau aux fraises'), 'The text of the e-mail');
        equal(await page.locator('.bal-ligne.is-neuf').count(), 4, 'It is read now');
        await page.keyboard.press('Escape'); check(/^\d+$/.test(await focus(page)), 'Escape goes back to the line');
        await page.click('.bal-ligne >> nth=1'); await page.waitForSelector('.bal-cadre iframe');
        const frame = page.frameLocator('.bal-cadre iframe'); await frame.locator('b').waitFor();
        equal(await page.evaluate(() => [window.hacked, document.querySelector('.bal-cadre iframe').contentDocument]), [undefined, null], 'The script of an e-mail does not run, and its frame is a stranger to the Panel'); equal(outside, [], 'Nothing is fetched outside');
        await shot('html');
        await page.click('text="Les afficher"'); await page.waitForTimeout(400);
        check(outside.includes('http://outside.test/pixel.gif'), 'The pictures come after the click');
        const [popup] = await Promise.all([context.waitForEvent('page'), frame.locator('a').click()]); check(popup.url().startsWith('https://outside.test/menu') || popup.url() === 'about:blank', 'A link opens a new tab'); await popup.close();
        await page.click('.bal-ligne >> nth=2'); await page.waitForSelector('.bal-pieces a');
        const file = await context.request.get(await page.getAttribute('.bal-pieces a', 'href').then(h => new URL(h, at.url).href));
        check(file.headers()['content-type'].startsWith('application/pdf') && (await file.text()).startsWith('%PDF'), 'The attachment opens');
        await page.click('.bal-ligne >> nth=3'); await page.waitForFunction(t => document.querySelector('.bal-lire h2') && document.querySelector('.bal-lire h2').textContent === t, LONG); equal(await flat(page), 0, 'A long subject wraps');
        await page.click('.bal-ligne >> nth=4'); await page.waitForSelector('.bal-cadre iframe'); await page.frameLocator('.bal-cadre iframe').locator('img').waitFor();
        for (let i = 0; i < 40 && await page.frameLocator('.bal-cadre iframe').locator('img').evaluate(e => e.naturalWidth) !== 10; i++) { await page.waitForTimeout(50); } equal(await page.frameLocator('.bal-cadre iframe').locator('img').evaluate(e => e.naturalWidth), 10, 'An embedded picture shows');
        await page.frameLocator('.bal-cadre iframe').locator('p').click(); await page.keyboard.press('Escape'); await page.waitForFunction(() => !document.querySelector('.bal-lire')); check(/^\d+$/.test(await focus(page)), 'Escape works from inside the e-mail');

        // 4. An answer with a template and an offer.
        await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-texte'); await page.click('text="Répondre"');
        equal(await focus(page), 'texte', 'An answer starts in the text');
        equal([await page.inputValue('[name=a]'), await page.inputValue('[name=objet]')], ['Sophie Lambert <sophie@example.be>', 'Re: Gâteau pour 20 personnes samedi'], 'To whom and about what');
        await page.selectOption('[name=modele]', 'offre');
        check((await page.inputValue('[name=texte]')).startsWith('Bonjour Sophie,') && /\{offre\} \(\{total\}\)/.test(await page.inputValue('[name=texte]')) && (await page.inputValue('[name=texte]')).includes('> Je voudrais un gâteau'), 'The template, over the e-mail answered');
        await page.click('text="Envoyer"'); await page.waitForFunction(() => document.querySelector('.bal-envoi .error').textContent !== '');
        equal(await page.innerText('.bal-envoi .error'), 'Complétez {offre} avant d’envoyer.', 'A gap is not sent'); equal(letters().length, 0, 'and nothing left');
        await page.click('[data-choix=offre]'); await page.waitForSelector('[data-joindre]'); await page.fill('[name=choix-q]', 'lambert'); equal(await page.locator('[data-joindre]').count(), 1, 'Search among the offers'); await shot('offre');
        await page.click('[data-joindre]');
        check((await page.inputValue('[name=texte]')).includes('notre offre n° 412 (48,00 €) pour le 14/01/2027'), 'The offer fills the template');
        await page.setInputFiles('[name=fichiers]', { name: 'Plan d’accès.txt', mimeType: 'text/plain', buffer: Buffer.from('ici') }); await page.waitForFunction(() => document.querySelectorAll('.bal-ecrire .bal-pieces li').length === 2);
        check(await page.evaluate(() => document.querySelector('.bal-envoi').getBoundingClientRect().top - document.querySelector('.bal-ecrire .bal-pieces').getBoundingClientRect().bottom < 30), 'The text fills the height');
        await shot('ecrire'); equal(await flat(page), 0, 'No sideways scroll while writing');
        await page.click('text="Envoyer"'); await page.waitForFunction(() => document.querySelector('.bal-note').textContent !== '');
        equal(await page.innerText('.bal-note'), 'E-mail envoyé.', 'Sent');
        check(letters().length === 1 && /In-Reply-To: <m1@example\.be>/.test(letters()[0]) && letters()[0].includes('Offre_412_Sophie-Lambert.pdf') && letters()[0].includes("filename*=UTF-8''Plan%20d%E2%80%99acc%C3%A8s.txt"), 'One e-mail, in its thread, with its two files');
        check((await page.innerText('.bal-ligne >> nth=0')).includes('Répondu'), 'Marked as answered');
        await page.click('.bal-dossiers button >> nth=1'); equal(await page.innerText('.bal-note'), '', 'An old message does not stay'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 1);
        check((await page.innerText('.bal-ligne')).includes('À Sophie Lambert'), 'One copy in « Envoyés »');

        // 5. Archive, bin, unread, search.
        await page.click('.bal-dossiers button >> nth=0'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50);
        await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-texte'); await page.click('text="Archiver"');
        await page.waitForFunction(() => document.querySelectorAll('.bal-dossiers button').length === 4);
        equal(await page.innerText('.bal-note'), 'Archivé, dans un nouveau dossier.', 'Archived'); check(/^\d+$/.test(await focus(page)), 'The cursor is on the next line');
        await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-cadre'); await page.click('text="Marquer non lu"'); await page.waitForSelector('.bal-ligne.is-neuf'); checks++;
        await page.click('.bal-ligne >> nth=1'); await page.waitForSelector('.bal-pieces a'); await page.click('text="Corbeille" >> nth=1'); await page.waitForFunction(() => document.querySelector('.bal-note').textContent === 'Mis à la corbeille.'); checks++;
        await page.fill('[name=q]', 'Nouvelles 17'); await page.keyboard.press('Enter'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 1); checks++;
        await page.fill('[name=q]', 'introuvable'); await page.keyboard.press('Enter'); await page.waitForSelector('text=Aucun e-mail pour'); checks++;
        await page.fill('[name=q]', ''); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length > 40); checks++;

        // 6. What is typed is not lost.
        await page.click('text="Écrire"'); equal(await focus(page), 'a', 'A new e-mail starts with its recipient');
        await page.fill('[name=a]', 'marie@example.be'); await page.fill('[name=texte]', 'Un début');
        await page.click('.bal-ligne >> nth=1'); await page.waitForSelector('.bal-lire'); await page.click('text="Reprendre l’e-mail en cours"'); equal(await page.inputValue('[name=texte]'), 'Un début', 'It waits while another one is read');
        await page.keyboard.press('Escape'); await page.waitForSelector('.confirm'); await page.keyboard.press('Escape'); equal(await page.inputValue('[name=texte]'), 'Un début', 'Escape asks first');
        await page.keyboard.press('Escape'); await page.click('.confirm >> text="Abandonner"'); equal(await page.locator('.bal-ecrire').count(), 0, 'Then leaves it');
        await page.reload(); await page.waitForSelector('.bal-ligne'); checks++;
        await page.click('text="Fermer la boîte"'); await page.waitForSelector('.bal-porte'); await page.reload(); await page.waitForSelector('.bal-porte'); checks++;
        await enter(page); equal(errors, [], 'No error in the page'); await context.close();

        };
        const narrow = async () => {
        // 7. A narrow screen, one pane at a time; then a server that does not say whether it took the e-mail.
        const n = await open(at.silent, 820, 1180); await n.page.waitForSelector('.bal-porte'); await n.shot('ouvrir'); await enter(n.page, 'b'); await n.shot('liste'); equal(await flat(n.page), 0, 'No sideways scroll');
        equal(await n.page.locator('.bal-droite').isVisible(), false, 'The list alone');
        await n.page.click('.bal-ligne >> nth=0'); await n.page.waitForSelector('.bal-texte'); await n.shot('lire'); equal([await n.page.locator('.bal-liste').isVisible(), await flat(n.page)], [false, 0], 'The e-mail alone');
        await n.page.click('text="‹ Liste"'); check(await n.page.locator('.bal-liste').isVisible() && /^\d+$/.test(await focus(n.page)), 'Back to its line');
        await n.page.click('.bal-ligne >> nth=0'); await n.page.waitForSelector('.bal-texte'); await n.page.click('text="Répondre"'); await n.page.fill('[name=texte]', 'Bonjour, c’est noté.');
        await n.page.click('[data-choix=facture]'); await n.page.click('[data-joindre="12"]'); equal(await left(n.page, '.bal-retour') <= await left(n.page, '.bal-ecrire h2') + 1, true, '« Liste » is on the left'); await n.shot('ecrire'); equal(await flat(n.page), 0, 'No sideways scroll while writing');
        await n.page.click('text="Envoyer"'); await n.page.waitForSelector('text="Voir Envoyés"');
        equal([await n.page.innerText('.bal-envoi .error'), await n.page.inputValue('[name=texte]')], ['L’e-mail est peut-être parti ; sa copie est dans Envoyés. Demandez au client avant de le renvoyer.', 'Bonjour, c’est noté.'], 'No answer: said, and the text stays'); await n.shot('doute');
        await n.page.click('text="Voir Envoyés"'); await n.page.waitForFunction(() => document.querySelector('.bal-dossiers .is-on').textContent.includes('Envoyés')); await n.page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 1); await n.page.click('text="Reprendre l’e-mail en cours"');
        equal(await n.page.inputValue('[name=texte]'), 'Bonjour, c’est noté.', 'And comes back');
        equal(n.errors, [], 'No error in the page'); equal(n.outside, [], 'Nothing outside'); await n.context.close();
        };
        const phone = async () => { const s = await open(at.url, 390, 844); await s.page.waitForSelector('.bal-porte'); await enter(s.page, 'c'); equal(await flat(s.page), 0, 'No sideways scroll at 390'); await s.shot('liste');
            equal(await s.page.locator('.bal-dossiers button').evaluateAll(L => new Set(L.map(b => Math.round(b.getBoundingClientRect().width))).size), 1, 'The folders are equal on a phone'); equal(await s.page.locator('.bal-dossiers button').evaluateAll(L => [L.length, L.filter(b => b.scrollWidth > b.clientWidth).length]), [6, 0], 'All six, each one whole'); await s.page.click('text="Écrire"'); equal(await flat(s.page), 0, 'nor while writing'); check(await s.page.evaluate(() => { const t = s => document.querySelector(s).getBoundingClientRect(); const j = [...document.querySelectorAll('.bal-outils span')].find(e => e.textContent.trim().startsWith('Joindre')).getBoundingClientRect(); return Math.abs(j.top + j.height / 2 - t('[data-choix=offre]').top - t('[data-choix=offre]').height / 2) < 8 || j.height > 30; }), '« Joindre » stays with its buttons'); await s.shot('ecrire'); await s.context.close(); };
        const laptop = async () => { const t = await open(at.url, 1280, 800); await t.page.waitForSelector('.bal-porte'); await enter(t.page, 'd'); await t.page.click('.bal-ligne >> nth=0'); await t.page.waitForSelector('.bal-lire'); equal(await flat(t.page), 0, 'No sideways scroll at 1280'); await t.shot('lire');
            await t.page.selectOption('.bal-dossiers select', { label: 'Fournisseurs' }); await t.page.waitForSelector('text="Aucun e-mail ici."'); check(await t.page.locator('.bal-dossiers select.is-on').count() === 1 && await t.page.locator('.bal-dossiers button.is-on').count() === 0, 'The folders of the shop are in the same menu'); await t.context.close(); };

        // 8. A hostile e-mail: nothing before the click, and never with the session of the Panel.
        const hostile = async () => {
            const h = await open(at.url, 1440, 900); await h.context.addCookies([{ name: 'user_refresh_token', value: 'secret', domain: 'localhost', path: '/', sameSite: 'Lax', httpOnly: true }]);
            h.page.on('response', q => { if (q.url().endsWith('/Auth/logout')) { at.asked.push({ url: q.url(), cookie: '' }); } });
            await h.page.waitForSelector('.bal-porte'); await enter(h.page, 'e');
            const height = () => h.page.locator('.bal-cadre iframe').evaluate(e => e.offsetHeight), end = () => h.page.frameLocator('.bal-cadre iframe').locator('#fin').evaluate(e => e.getBoundingClientRect().bottom);
            await h.page.click('.bal-ligne >> nth=0'); await h.page.frameLocator('.bal-cadre iframe').locator('#fin').waitFor(); await h.page.waitForTimeout(500);
            equal(at.asked, [], 'Opening an e-mail asks the Panel for nothing');
            const first = await height(); await h.page.waitForTimeout(300); equal(await height(), first, 'Its height is settled'); check(first < 400 && first >= await end(), 'and fits its text: ' + first);
            await h.page.click('text="Les afficher"'); await h.page.waitForTimeout(500);
            await h.page.click('.bal-ligne >> nth=1'); await h.page.click('text="Les afficher"'); await h.page.waitForTimeout(600);
            check(at.asked.some(q => q.url.startsWith('/Client/')) && at.asked.some(q => q.url === '/photo.png'), 'The pictures come after the click: ' + JSON.stringify(at.asked));
            equal(at.asked.filter(q => q.cookie !== ''), [], 'and never carry the session, even sent on to the Panel');
            await h.page.click('.bal-ligne >> nth=2'); await h.page.frameLocator('.bal-cadre iframe').locator('#fin').waitFor(); await h.page.waitForTimeout(500);
            check(await end() > 30000 && await height() >= await end(), 'A very long e-mail is whole'); await h.context.close();
        };

        // 9. Another tab opens another mailbox.
        const two = async () => {
            const a = await open(at.other, 1440, 900); await a.page.waitForSelector('.bal-porte'); await enter(a.page, 'f');
            await a.page.click('.bal-ligne >> nth=0'); await a.page.waitForSelector('.bal-texte'); await a.page.click('text="Transférer"'); await a.page.fill('[name=a]', 'marie@example.be'); await a.page.fill('[name=texte]', 'Pour toi');
            const b = await a.context.newPage(); await b.goto(at.other); await b.waitForSelector('.bal-ligne'); await b.click('text="Fermer la boîte"'); await b.waitForSelector('.bal-porte'); await enter(b, 'g'); await b.close();
            await a.page.click('text="Envoyer"');
            equal(await note(a.page), 'La boîte ouverte est maintenant g@example.be.', 'The other mailbox is said'); equal(letters('other'), [], 'and nothing leaves from it');
            await a.page.waitForSelector('.bal-ligne'); equal(await a.page.innerText('.bal-adresse'), 'g@example.be', 'The page shows the mailbox that is open');
            await a.page.click('text="Reprendre l’e-mail en cours"');
            equal([await a.page.inputValue('[name=texte]'), await a.page.locator('.bal-ecrire .bal-pieces li').count(), await a.page.innerText('.bal-envoi .error')], ['Pour toi', 0, 'Cet e-mail partira de g@example.be, sans l’e-mail d’origine.'], 'The draft waits, without an e-mail of the other mailbox');
            await a.context.close();
        };

        // 10. Drafts: the offer that is replaced, the first key of an answer, a list that stays as it was.
        const drafts = async () => {
            const { page, context, errors } = await open(at.other, 1440, 900); await page.waitForSelector('.bal-porte'); await enter(page, 'h');
            const text = () => page.inputValue('[name=texte]'), to = () => page.inputValue('[name=a]'), attach = async id => { await page.click('[data-choix=offre]'); await page.click(`[data-joindre="${id}"]`); };
            await page.click('text="Écrire"'); await attach(412); await page.selectOption('[name=modele]', 'offre');
            check((await text()).startsWith('Bonjour Sophie,') && (await text()).includes('412 (48,00 €) pour le 14/01/2027') && (await to()).includes('sophie@'), 'The first offer');
            await page.fill('[name=texte]', (await text()) + '\nPS : la terrasse est ouverte.');
            await page.click('[data-bal=retirer]');
            check(await to() === '' && (await text()).startsWith('Bonjour,') && (await text()).includes('{offre} ({total}) pour le {jour}') && (await text()).includes('terrasse') && (await page.inputValue('[name=objet]')).includes('{offre}'), 'Taken away, it leaves its gaps: ' + await text());
            await attach(411);
            check((await to()).includes('marc@') && (await text()).includes('411 (48,00 €) pour le {jour}') && !/412|Sophie/.test(await text() + await page.inputValue('[name=objet]')), 'The second one fills them: ' + await to() + ' ' + await text());
            await attach(412); check((await to()).includes('sophie@') && (await text()).includes('412 (48,00 €) pour le 14/01/2027') && !/411|Marc/.test(await text()), 'Replaced in one go: ' + await text());
            await page.fill('[name=a]', 'autre@example.be'); await page.click('[data-bal=retirer]'); equal(await to(), 'autre@example.be', 'An address that was typed stays');
            await page.click('[data-choix=facture]'); await page.selectOption('[name=choix-an]', String(new Date().getFullYear() - 1)); await page.fill('[name=choix-q]', 'voisin');
            await page.setInputFiles('[name=fichiers]', { name: 'a.txt', mimeType: 'text/plain', buffer: Buffer.from('ici') }); await page.waitForFunction(() => document.querySelectorAll('.bal-ecrire .bal-pieces li').length === 1);
            equal([await page.inputValue('[name=choix-q]'), await page.inputValue('[name=choix-an]')], ['voisin', String(new Date().getFullYear() - 1)], 'The list keeps its search and its year');
            await page.click('text="Annuler"'); await page.click('.confirm >> text="Abandonner"');

            await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-texte'); await page.click('text="Répondre"'); await page.keyboard.type('Oui');
            await page.selectOption('[name=modele]', 'accuse'); await page.click('.confirm >> text="Remplacer"'); await page.waitForFunction(() => document.querySelector('[name=texte]').value.startsWith('Bonjour Sophie'));
            check((await text()).includes('> Je voudrais un gâteau') && !(await text()).includes('Oui'), 'The words of the client stay under the template: ' + await text());
            await page.click('text="Annuler"'); await page.click('.confirm >> text="Abandonner"'); await page.click('text="Répondre"'); await page.keyboard.press('Escape'); equal([await page.locator('.confirm').count(), await page.locator('.bal-ecrire').count()], [0, 0], 'An answer without a word is left without a question');
            await page.click('text="Répondre"'); await page.keyboard.press('Control+End'); await page.keyboard.type(' (voir)'); await page.keyboard.press('Escape'); check(await page.locator('.confirm').isVisible(), 'A note in the quotation counts');
            await page.click('.confirm >> text="Abandonner"'); equal(errors, [], 'No error in the page'); await context.close();
        };

        // 11. Answers that come late do not take the screen, and are said wherever one is.
        const late = async () => {
            const { page, context } = await open(at.silent, 1440, 900); await page.waitForSelector('.bal-porte'); await enter(page, 'i');
            await slow(page, 'message', 600); await page.click('.bal-ligne >> nth=0'); await page.click('text="Écrire"'); await page.fill('[name=a]', 'x@example.be'); await page.focus('[name=texte]'); await page.keyboard.type('Un');
            await page.waitForTimeout(900); await page.keyboard.type(' mot'); equal([await focus(page), await page.inputValue('[name=texte]')], ['texte', 'Un mot'], 'An e-mail that arrives leaves the one being written');
            await page.unrouteAll(); await page.unrouteAll({ behavior: 'ignoreErrors' });
            await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-texte'); await slow(page, 'geste', 600); await page.click('text="Archiver"'); await page.click('text="Reprendre l’e-mail en cours"'); await page.keyboard.type('Et ');
            await note(page); await page.keyboard.type('un'); equal([await focus(page), await page.locator('.bal-ecrire').count()], ['texte', 1], 'Nor does an e-mail that is filed away'); equal(await page.locator('.bal-ligne').first().innerText().then(t => t.includes('Gâteau')), false, 'It left the list');
            await page.unrouteAll({ behavior: 'ignoreErrors' }); await slow(page, 'envoyer', 700); await page.click('text="Envoyer"'); await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-lire');
            await page.click('text="Écrire"'); equal([await page.locator('.confirm').count(), await note(page)], [0, 'Un e-mail est en train de partir : patientez.'], 'An e-mail on its way is not given up');
            await page.waitForFunction(() => /peut-être parti/.test(document.querySelector('.bal-note').textContent)); check(await page.locator('.bal-note.error').count() === 1 && await page.locator('.bal-lire').count() === 1, 'A doubt is said while another e-mail is read');
            await page.unrouteAll({ behavior: 'ignoreErrors' }); await page.route(u => u.pathname.endsWith('/boite/envoyer'), r => r.fulfill({ status: 200, contentType: 'text/html', body: '<b>Warning</b> {"ok":true}' }));
            await page.click('text="Reprendre l’e-mail en cours"'); await page.click('text="Envoyer"'); await page.waitForFunction(() => document.querySelector('.bal-envoi .error').textContent !== '' && !document.querySelector('.bal-envoi .is-busy'));
            equal(await page.innerText('.bal-envoi .error'), 'L’e-mail est peut-être parti : regardez dans Envoyés avant de le renvoyer.', 'An answer that cannot be read is a doubt'); await context.close();
        };
        // 12. The same form in the settings: the mailbox opens there, the page of the mailbox finds it open, and the other way round.
        const settings = async () => {
            const { page, context, errors, shot } = await open(at.url.replace('/mailbox', '/settings/mailbox'), 1440, 900); await page.waitForSelector('.bal-porte');
            equal([await page.innerText('.page-tabs__tab.is-on'), await page.inputValue('[name=adresse]'), await focus(page)], ['Boîte mail', 'halle@example.be', 'motDePasse'], 'A tab of the settings, the address of the shop, ready to type');
            await shot('reglages'); await page.fill('[name=adresse]', 'j@example.be'); await page.fill('[name=motDePasse]', 'wrong'); await page.keyboard.press('Enter');
            await page.waitForFunction(() => document.querySelector('.bal-porte .error').textContent !== ''); equal(await page.innerText('.bal-porte .error'), 'Adresse ou mot de passe refusé par le serveur mail.', 'A refusal is said under the field');
            await page.fill('[name=motDePasse]', PASSWORD); await page.keyboard.press('Enter'); await page.waitForSelector('text="Lire les e-mails"');
            check((await page.innerText('.bal-porte')).includes('j@example.be') && await page.locator('.bal, [name=motDePasse]').count() === 0, 'Open: its address, neither the e-mails nor a password'); equal(await page.evaluate(() => document.activeElement.textContent), 'Lire les e-mails', 'The next step is ready'); await shot('reglages-ouverte');
            await page.click('.page-tabs >> text="Mon profil"'); equal(await page.locator('.bal-porte').count(), 0, 'Another tab'); await page.click('.page-tabs >> text="Boîte mail"'); await page.waitForSelector('text="Lire les e-mails"'); check(page.url().endsWith('/settings/mailbox'), 'And back, with its address');
            await page.click('text="Lire les e-mails"'); await page.waitForSelector('.bal-ligne'); check(page.url().endsWith('/panel/mailbox'), 'The mailbox is open there too');
            await page.goBack(); await page.waitForSelector('text="Fermer la boîte"'); await page.click('text="Fermer la boîte"'); await page.waitForSelector('[name=motDePasse]'); await page.goto(at.url); await page.waitForSelector('[name=motDePasse]');
            equal(await page.locator('.bal').count(), 0, 'Closed in the settings, closed everywhere'); equal(errors.filter(e => !/40[14]/.test(e)), [], 'No error in the page'); await context.close();
        };
        // 13. What the server still needs, step by step, in the settings; then an e-mail to oneself.
        const steps = page => page.$$eval('.bal-etapes li', L => L.map(l => l.querySelector('b').textContent + ' : ' + l.querySelector('.bal-fait').textContent));
        const service = async () => {
            const { page, context, errors, shot } = await open(at.preview.replace('/mailbox', '/settings/mailbox'), 1440, 900); await page.waitForSelector('.bal-etapes');
            await page.waitForFunction(() => !document.querySelector('.bal-service .is-busy'));
            equal(await steps(page), ['Lecture des e-mails : Joignable', 'Envoi des e-mails : Ne répond pas', 'Clé du serveur : Manque', 'Boîte du magasin : À ouvrir', 'Confirmations du webshop : Actives'], 'Each step with its real state');
            equal(await page.locator('[name=motDePasse]').count(), 0, 'No password is asked before the key'); check((await page.innerText('.bal-service')).includes('127.0.0.1:1'), 'The address to open is named'); await shot('service-sans-cle');
            equal(errors, [], 'No error without the key'); await context.close();
            const b = await open(at.own.replace('/mailbox', '/settings/mailbox'), 1440, 900); await b.page.waitForSelector('[name=motDePasse]'); equal(await focus(b.page), 'motDePasse', 'The steps do not take the focus');
            await b.page.fill('[name=adresse]', 'k@example.be'); await b.page.fill('[name=motDePasse]', PASSWORD); await b.page.keyboard.press('Enter'); await b.page.waitForSelector('text="Lire les e-mails"');
            await b.page.waitForFunction(() => !document.querySelector('.bal-service .is-busy'));
            equal(await steps(b.page), ['Lecture des e-mails : Joignable', 'Envoi des e-mails : Joignable', 'Clé du serveur : Posée', 'Boîte du magasin : Ouverte', 'Confirmations du webshop : Actives'], 'All in service'); check((await b.page.getAttribute('.bal-etapes a', 'href')).endsWith('/webshop/settings#ws-mail'), 'Where the webshop has its own mailbox'); await b.shot('service-ouverte');
            await b.page.click('text="M’envoyer un e-mail d’essai"'); await b.page.waitForFunction(() => /Envoyé à/.test(document.querySelector('.bal-service [role=status]').textContent));
            equal(await b.page.innerText('.bal-service [role=status]'), 'Envoyé à k@example.be. Il arrive dans « Lire les e-mails ».', 'It says where it went');
            const sent = fs.readdirSync(path.join(dir, 'own')).map(f => fs.readFileSync(path.join(dir, 'own', f), 'utf8')); check(sent.length === 1 && /To:.*k@example\.be/.test(sent[0]), 'One e-mail, to oneself');
            equal(b.errors, [], 'No error in service'); await b.context.close();
        };
        // 14. The sorting: one tile for each kind, above the inbox only.
        const sorting = async () => {
            const { page, context, errors, shot } = await open(at.url, 1440, 900); await page.waitForSelector('.bal-porte'); await enter(page, 'l');
            const tiles = () => page.locator('.bal-tri button').evaluateAll(L => L.map(b => b.innerText.replace(/\s+/g, ' ').replace(' non lus', '').trim())), subjects = () => page.locator('.bal-ligne .bal-objet').allInnerTexts(), count = n => page.waitForFunction(k => document.querySelectorAll('.bal-ligne').length === k, n);
            const counted = t => page.waitForFunction(x => [...document.querySelectorAll('.bal-tri button')].some(b => b.innerText.replace(/\s+/g, ' ').replace(' non lus', '').trim() === x), t);
            await counted('Factures 2'); equal(await tiles(), ['Tous 5', 'Personnes 3', 'Commandes 0', 'Factures 2', 'Notifications 0', 'Publicités 0'], 'The unread of each kind');
            const sizes = await page.locator('.bal-tri button').evaluateAll(L => L.map(b => [Math.round(b.getBoundingClientRect().width), Math.round(b.getBoundingClientRect().height), b.scrollWidth > b.clientWidth])); check(sizes.every(x => Math.abs(x[0] - sizes[0][0]) <= 1 && x[1] === sizes[0][1] && !x[2]), 'Equal tiles, nothing cut: ' + JSON.stringify(sizes)); await shot('tri-tous');
            await page.click('.bal-tri >> [data-genre=factures]'); await count(2); equal(await subjects(), ['Votre facture de décembre', LONG], 'The invoices alone'); equal(await page.locator('.bal-tri [aria-pressed=true]').innerText().then(t => t.split(/\s/)[0]), 'Factures', 'The tile says so'); equal(await page.evaluate(() => document.activeElement.dataset.genre), 'factures', 'The focus stays on it');
            await page.click('.bal-ligne'); await page.waitForSelector('.bal-lire h2'); await counted('Factures 1'); equal((await tiles())[0], 'Tous 4', 'Read: one less, there and in all'); await shot('tri-factures');
            await page.click('text="Marquer non lu"'); await counted('Factures 2');
            await page.click('.bal-tri >> [data-genre=pubs]'); await count(50); check((await subjects()).every(t => t.startsWith('Nouvelles')), 'The advertising alone, the read ones too');
            await page.fill('[name=q]', 'Nouvelles 7'); await page.keyboard.press('Enter'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length < 20 && document.querySelectorAll('.bal-ligne').length); check((await subjects()).every(t => t.startsWith('Nouvelles 7')), 'A search stays in the kind'); await page.fill('[name=q]', ''); await count(50);
            await page.click('.bal-tri >> [data-genre=commandes]'); await page.waitForSelector('.bal-lignes .bal-vide >> text="Aucun e-mail ici."'); checks++;
            await page.click('.bal-dossiers >> text="Envoyés"'); equal(await page.locator('.bal-tri [data-genre]').count(), 0, 'Only above the inbox'); await page.click('.bal-dossiers >> text="Réception"'); await count(50); equal(await page.locator('.bal-tri [aria-pressed=true]').innerText().then(t => t.split(/\s/)[0]), 'Tous', 'Back on all');
            for (const [w, h] of [[1920, 1080], [820, 1100], [390, 844]]) { await page.setViewportSize({ width: w, height: h }); equal(await flat(page), 0, 'No sideways scroll at ' + w); equal(await page.locator('.bal-tri button').evaluateAll(L => L.filter(b => b.scrollWidth > b.clientWidth).length), 0, 'Nothing cut at ' + w); }
            await shot('tri-390');
            // The figures come late, in the middle of a click: the click is not lost.
            await page.setViewportSize({ width: 1440, height: 900 }); await slow(page, 'tri', 1500);
            for (const [what, sel, done] of [['an e-mail', '.bal-ligne >> nth=3', '.bal-lire h2'], ['a tile', '.bal-tri [data-genre=factures]', '.bal-tri [data-genre=factures][aria-pressed=true]']]) {
                const answer = page.waitForResponse(r => r.url().includes('/boite/tri')); await page.reload(); await page.waitForSelector('.bal-ligne'); await page.hover(sel); await page.mouse.down(); await answer; await page.waitForTimeout(150); await page.mouse.up();
                check(await page.waitForSelector(done, { timeout: 2000 }).then(() => true, () => false), 'The click on ' + what + ' is not lost');
            }
            equal(errors, [], 'No error in the sorting'); await context.close();
        };
        // 15. Several e-mails at once.
        const selection = async () => {
            const { page, context, errors, shot } = await open(at.url, 1440, 900); await page.waitForSelector('.bal-porte'); await enter(page, 'm');
            const count = n => page.waitForFunction(k => document.querySelectorAll('.bal-ligne').length === k, n), chosen = () => page.innerText('.bal-choisir label').then(t => t.trim()), tile = a => page.locator(`.bal-tri [data-lot=${a}]`), kinds = () => page.locator('.bal-tri [data-genre]').count(), box = n => page.locator('.bal-lignes [data-coche]').nth(n), told = t => page.waitForFunction(x => document.querySelector('.bal-note').textContent === x, t), folder = async (name, n) => { await page.click(`.bal-dossiers >> text="${name}"`); await count(n); };
            const top = () => page.locator('.bal-ligne').first().evaluate(e => Math.round(e.getBoundingClientRect().top)), before = await top();
            await box(0).click(); await box(3).click({ modifiers: ['Shift'] }); equal(await chosen(), '4 choisis', 'From one to the other with Shift'); equal(await top(), before, 'The list does not move under the hand'); await shot('choix');
            equal(await page.locator('.bal-tri [data-lot]').allInnerTexts(), ['Archiver', 'Corbeille', 'Spam', 'Lu', 'Non lu', 'Déplacer'], 'What can be done with them'); equal(await page.locator('.bal-lire').count(), 0, 'Choosing opens nothing');
            await box(1).click(); equal(await chosen(), '3 choisis', 'One less'); await page.keyboard.press('Escape'); equal([await chosen(), await kinds()], ['Tout choisir', 6], 'Escape: none, and the sorting is back');
            // Spam, then taken back.
            const first = await page.innerText('.bal-ligne >> nth=0 >> .bal-objet'); await box(0).click(); await box(1).click(); await tile('spam').click(); await told('2 e-mails mis dans les indésirables.'); check(await page.innerText('.bal-ligne >> nth=0 >> .bal-objet') !== first, 'They left the list'); await shot('annuler');
            await page.click('.bal-avis >> text="Annuler"'); await told('Annulé.'); await page.waitForFunction(t => document.querySelector('.bal-ligne .bal-objet').textContent === t, first); checks++;
            await box(0).click(); await tile('spam').click(); await told('Mis dans les indésirables.'); await folder('Indésirables', 1); equal(await tile('reception').innerText(), 'Pas un spam', 'In the unwanted ones'); check(await tile('reception').isDisabled(), 'Nothing chosen, nothing to press'); await box(0).click(); await tile('reception').click(); await told('Remis en réception.'); await folder('Réception', 50);
            // An old one comes back to its place, not on top.
            await page.click('text="Suivants ›"'); await count(5); await page.click('.bal-choisir input'); await tile('spam').click(); await told('5 e-mails mis dans les indésirables.'); await count(50); await page.click('.bal-avis >> text="Annuler"'); await told('Annulé.'); await page.waitForSelector('text="Suivants ›"'); equal(await page.innerText('.bal-ligne >> nth=2 >> .bal-objet'), 'Votre facture de décembre', 'The old ones are not on top');
            // To a new folder, from the keyboard.
            await box(0).click(); await tile('deplacer').click(); await page.selectOption('.bal-tri [name=vers]', '+'); await page.fill('.bal-tri [name=nouveau]', 'Clients'); await shot('deplacer'); await page.keyboard.press('Enter'); await told('Déplacé, dans un nouveau dossier.'); await page.waitForSelector('.bal-dossiers select[name=dossier] >> text=Clients', { state: 'attached' }); checks++;
            // All of a kind, beyond the page.
            await page.click('.bal-tri [data-genre=""]'); await page.click('.bal-choisir input'); equal(await chosen(), '50 choisis', 'The page'); await page.click('.bal-choisir >> text="Choisir les 54"'); equal(await chosen(), '54 choisis', 'All of them'); await tile('lu').click(); await page.waitForFunction(() => !document.querySelector('.bal-ligne.is-neuf')); await page.waitForFunction(() => /^Tous\s*0/.test(document.querySelector('.bal-tri [data-genre=""]').innerText)); checks++;
            await page.click('.bal-tri [data-genre=pubs]'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50 && [...document.querySelectorAll('.bal-objet')].every(e => e.textContent.startsWith('Nouvelles')));
            await page.click('.bal-choisir input'); await tile('corbeille').click(); await told('50 e-mails mis à la corbeille.'); await page.waitForSelector('.bal-lignes .bal-vide >> text="Aucun e-mail ici."'); checks++;
            await folder('Corbeille', 50); await box(0).click(); await tile('effacer').click(); await shot('effacer'); equal(await page.innerText('.bal-tri p'), 'Effacer cet e-mail pour de bon ?', 'Asked before'); await page.click('.bal-tri >> text="Retour"'); equal(await page.locator('.bal-ligne').count(), 50, 'Not erased'); await tile('effacer').click(); await page.click('.bal-tri >> text="Effacer"'); await told('Effacé.'); await count(49); equal(await page.locator('.bal-avis button').count(), 0, 'and that has no way back');
            // One that is open.
            await folder('Réception', 4); await page.click('.bal-ligne >> nth=0'); await page.click('.bal-gestes >> text="Spam"'); await told('Mis dans les indésirables.'); await page.click('.bal-avis >> text="Annuler"'); await told('Annulé.'); await count(4);
            // One that is chosen and open, filed with its own button: it is no longer chosen.
            await box(0).click(); await page.click('.bal-ligne >> nth=0'); await page.click('.bal-gestes >> text="Archiver"'); await page.waitForFunction(() => /^Archivé/.test(document.querySelector('.bal-note').textContent)); equal(await chosen(), 'Tout choisir', 'Filed: no longer chosen'); await page.click('.bal-avis >> text="Annuler"'); await told('Annulé.'); await count(4);
            // While a gesture is on its way, the shop writes: the cursor stays in the text.
            await slow(page, 'geste', 900); await box(0).click(); await tile('nonlu').click(); await page.click('text="Écrire"'); await page.fill('[name=a]', 'marie@example.be'); await page.click('[name=texte]'); await page.keyboard.type('Bon'); await page.waitForFunction(() => document.querySelector('.bal-ligne').classList.contains('is-neuf')); await page.keyboard.type('jour a vous'); equal(await page.inputValue('[name=texte]').then(t => t.includes('Bonjour a vous')), true, 'The cursor stays in the text'); await page.fill('[name=texte]', ''); await page.fill('[name=a]', ''); await page.keyboard.press('Escape');
            // On a phone, an e-mail opened while it is on its way out: back to the list, not an empty page.
            await page.setViewportSize({ width: 390, height: 844 }); await box(0).click(); await tile('archiver').click(); await page.click('.bal-ligne >> nth=0'); await count(3); check(await page.locator('.bal-ligne').first().isVisible(), 'Back to the list'); await page.click('.bal-avis >> text="Annuler"'); await told('Annulé.'); await count(4);
            await page.unroute(u => u.pathname.endsWith('/boite/geste')).catch(() => {});
            for (const [w, h] of [[1920, 1080], [820, 1100], [390, 844]]) { await page.setViewportSize({ width: w, height: h }); equal(await flat(page), 0, 'No sideways scroll at ' + w); }
            await box(0).click(); equal(await page.locator('.bal-tri button').evaluateAll(L => L.filter(b => b.scrollWidth > b.clientWidth).length), 0, 'Nothing cut on a phone'); await shot('choix-390');
            equal(errors, [], 'No error in the selection'); await context.close();
        };
        // 16. What goes wrong with several e-mails, and the figures that follow by themselves.
        const mishaps = async () => {
            const { page, context, errors } = await open(at.url, 1440, 900); await page.clock.install(); await page.reload(); await page.waitForSelector('.bal-porte'); await enter(page, 'n');
            const chosen = () => page.innerText('.bal-choisir label').then(t => t.trim()), box = path.join(dir, 'mail', 'n@example.be');
            let sent = []; await page.route(u => u.pathname.endsWith('/boite/geste'), async r => { sent.push(JSON.parse(r.request().postData())); await r.fetch(); await r.abort(); });
            await page.click('.bal-choisir input'); await page.click('.bal-choisir >> text="Choisir les 55"'); await page.click('.bal-tri [data-lot=corbeille]'); await page.waitForSelector('.bal-note.error'); await page.waitForSelector('.bal-lignes .bal-vide');
            equal([sent.length, sent[0].tout.total], [1, 55], 'How many were shown goes with it'); check(await page.locator('.bal-choisir').isHidden(), 'The answer got lost: nothing stays chosen, and the list is read again'); await page.unrouteAll();
            fs.writeFileSync(path.join(box, 'new', '1800000000.M1.test'), mail('Jan <jan@example.be>', 'Commande pour samedi', 'Bonjour.')); execFileSync('chown', ['-R', execFileSync('stat', ['-c', '%u:%g', box]).toString().trim(), path.join(box, 'new')]);
            await page.clock.fastForward(181000); await page.waitForFunction(() => /^Commandes\s*1/.test(document.querySelector('.bal-tri [data-genre=commandes]').innerText)); checks++;
            // Of all of them, one is filed alone: the others still go, and the one that is open from another page closes with them.
            await page.click('.bal-dossiers >> text="Corbeille"'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50); await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-gestes'); await page.locator('.bal-pages button').last().click(); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length < 50);
            const all = async () => { await page.click('.bal-choisir input'); await page.click('.bal-choisir >> text=/^Choisir les/'); };
            await all(); equal(await chosen(), '55 choisis', 'All of the bin');
            await page.click('.bal-tri [data-lot=deplacer]'); await page.selectOption('.bal-tri select', '+'); await page.fill('.bal-tri [name=nouveau]', 'Dupont S.A.'); await page.press('.bal-tri [name=nouveau]', 'Enter'); await page.waitForSelector('.bal-note.error'); equal([await chosen(), await page.inputValue('.bal-tri [name=nouveau]')], ['55 choisis', 'Dupont S.A.'], 'A name that is refused: only the name is to correct'); await page.keyboard.press('Escape');
            if (await page.locator('.bal-choisir input').isChecked() === false) { await all(); }
            await page.click('.bal-tri [data-lot=lu]'); await page.waitForFunction(() => !/\d choisi/.test(document.querySelector('.bal-choisir').innerText)); await all();
            await page.click('.bal-ligne >> nth=1'); await page.waitForSelector('.bal-gestes >> text="Archiver"'); await page.click('.bal-gestes >> text="Archiver"'); await page.waitForFunction(() => /^54 choisis/.test(document.querySelector('.bal-choisir').innerText)); checks++;
            await page.click('.bal-tri [data-lot=nonlu]'); await page.waitForFunction(() => !/\d choisi/.test(document.querySelector('.bal-choisir').innerText)); check(await page.locator('.bal-note.error').count() === 0, 'and the others follow');
            await page.locator('.bal-pages button').first().click(); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50); await page.click('.bal-ligne >> nth=0'); await page.waitForSelector('.bal-gestes >> text="Archiver"'); await page.locator('.bal-pages button').last().click(); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 4);
            // The last page goes, and the answer gets lost: the page before it.
            await page.route(u => u.pathname.endsWith('/boite/geste'), async r => { await r.fetch(); await r.abort(); }); await page.click('.bal-choisir input'); await page.click('.bal-tri [data-lot=archiver]'); await page.waitForSelector('.bal-note.error'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50); checks++; await page.unrouteAll();
            // The figures asked for first come back last: the old ones do not stay.
            await page.click('.bal-dossiers >> text="Corbeille"'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 50); await page.click('.bal-dossiers >> text="Réception"'); await page.waitForFunction(() => document.querySelectorAll('.bal-ligne').length === 1);
            let late = 0; await page.route(u => u.pathname.endsWith('/dashboard/boite'), async r => { const a = await r.fetch(); if (++late === 1) { await new Promise(done => setTimeout(done, 1500)); } await r.fulfill({ response: a }).catch(() => {}); });
            const act = async a => { await page.locator('[data-coche]').first().click(); await page.click(`.bal-tri [data-lot=${a}]`); await page.waitForSelector('.bal-tri [data-genre]'); };
            await act('nonlu'); await page.waitForTimeout(400); await act('lu'); await page.waitForTimeout(2200); check(/^Tous\s*0/.test(await page.innerText('.bal-tri [data-genre=""]')), 'The latest figures win: ' + await page.innerText('.bal-tri [data-genre=""]'));
            await context.close();
            // A mailbox with nowhere to go yet: the name of the first folder is asked at once.
            const p = await open(at.url, 1440, 900); await p.context.route(u => u.pathname.endsWith('/dashboard/boite'), async r => { const a = await r.fetch(), d = await a.json(); if (d.dossiers) { d.dossiers = d.dossiers.filter(x => ['inbox', 'sent'].includes(x.role)); } await r.fulfill({ response: a, json: d }); });
            await p.page.waitForSelector('.bal-porte'); await enter(p.page, 'o'); await p.page.locator('[data-coche]').first().click(); await p.page.click('.bal-tri [data-lot=deplacer]'); check(await p.page.locator('.bal-tri [name=nouveau]').isVisible(), 'The name of the first folder'); await p.context.close();
        };
        /** The address book under « À » and « Cc » (bmContacts): the clients, the companies and the suppliers of the shop. */
        const carnet = async () => {
            const { context, page, shot } = await open(at.url, 1440, 900);
            await page.waitForSelector('.bal-porte'); await enter(page, 'g');
            await page.click('[data-bal=ecrire]'); await page.waitForSelector('.bal-ecrire');
            await page.locator('[name=a]').pressSequentially('s'); await page.waitForTimeout(500);
            equal(await page.locator('.bal-carnet').count(), 0, 'One letter: nothing opens');
            await page.locator('[name=a]').pressSequentially('am'); await page.waitForSelector('.bal-carnet button');
            equal((await page.locator('.bal-carnet p').allInnerTexts()).map(t => t.toLowerCase()), ['clients', 'sociétés', 'fournisseurs'], 'The three kinds, in this order');
            const L = await page.locator('.bal-carnet button').allInnerTexts();
            check(L.some(x => /Sam Verheyden · Corbais/.test(x) && /sam\.verheyden@example\.be/.test(x)), 'A client, its city and its e-mail: ' + L.join(' | '));
            check(L.some(x => /Samyn & Fils SRL/.test(x)) && L.some(x => /Marc Dubois · Sambre Boissons/.test(x)), 'A company, and the contact of a supplier under its name');
            check(!L.some(x => /Délice Farines/.test(x)), 'What the search does not find stays out');
            equal(await page.getAttribute('[name=a]', 'aria-expanded'), 'true', 'The field says the list is open');
            await shot('carnet');
            await page.keyboard.press('ArrowDown'); await page.keyboard.press('Enter');
            const un = await page.inputValue('[name=a]');
            equal([un, await page.locator('.bal-carnet').count()], ['Samyn & Fils SRL <compta@samyn-fils.be>, ', 0], 'Enter writes the address and shuts the list');
            await page.locator('[name=a]').pressSequentially('samb'); await page.waitForSelector('.bal-carnet button');
            await page.click('.bal-carnet button >> nth=0');
            equal(await page.inputValue('[name=a]'), un + 'Sambre Boissons <commandes@sambre-boissons.be>, ', 'A second address keeps the first');
            await page.click('[data-bal=cc]'); await page.locator('[name=cc]').pressSequentially('sam'); await page.waitForSelector('.bal-cc .bal-carnet button');
            await page.keyboard.press('Escape');
            equal([await page.locator('.bal-carnet').count(), await page.locator('.bal-ecrire').count()], [0, 1], 'Escape shuts the list, not the e-mail');
            await page.fill('[name=cc]', ''); await page.locator('[name=cc]').pressSequentially('sam@ailleurs.be'); await page.waitForTimeout(500);
            equal(await page.locator('.bal-carnet').count(), 0, 'An address typed whole asks for nothing');
            // The same letters are not asked for twice: the second « sam » opens without another call.
            let appels = 0, lent = false, muet = false;
            await page.route(u => u.pathname.endsWith('/dashboard/boite/contacts'), async r => {
                appels++;
                if (muet) { await r.fulfill({ status: 502, contentType: 'application/json', body: '{"error":"TF Buddy ne répond plus"}' }); return; }
                if (lent) { await new Promise(done => setTimeout(done, 1200)); }
                await r.continue();
            });
            await page.fill('[name=a]', ''); await page.locator('[name=a]').pressSequentially('sam'); await page.waitForSelector('.bal-carnet button');
            equal(appels, 0, 'A search already made is not asked again');
            // What the field says while it waits, when it finds nobody, and when TF Buddy says nothing at all.
            lent = true; await page.fill('[name=a]', ''); await page.locator('[name=a]').pressSequentially('lamb');
            await page.waitForSelector('.bal-carnet-dit');
            equal(await page.innerText('.bal-carnet-dit'), 'Recherche…', 'It says it is searching');
            await shot('carnet-attente');
            await page.waitForSelector('.bal-carnet button');
            equal(await page.locator('.bal-carnet-dit').count(), 0, 'The people take the place of the wait');
            lent = false; await page.fill('[name=a]', ''); await page.locator('[name=a]').pressSequentially('zzz');
            await page.waitForFunction(() => { const p = document.querySelector('.bal-carnet-dit'); return p && p.textContent.startsWith('Aucun'); });
            equal(await page.innerText('.bal-carnet-dit'), 'Aucun contact de ce nom.', 'Nobody found is said');
            muet = true; await page.fill('[name=a]', ''); await page.locator('[name=a]').pressSequentially('qqq');
            await page.waitForFunction(() => { const p = document.querySelector('.bal-carnet-dit'); return p && p.textContent.startsWith('Le carnet'); });
            equal(await page.innerText('.bal-carnet-dit'), 'Le carnet du magasin n’a pas répondu.', 'A mute TF Buddy is said, not hidden');
            await page.keyboard.press('Escape');
            equal([await page.locator('.bal-carnet').count(), await page.locator('.bal-ecrire').count()], [0, 1], 'Escape shuts what the book says, not the e-mail');
            muet = false; await page.setViewportSize({ width: 390, height: 844 });
            await page.fill('[name=a]', ''); await page.locator('[name=a]').pressSequentially('sam'); await page.waitForSelector('.bal-carnet button');
            equal(await flat(page), 0, 'No sideways scroll at 390');
            await context.close();
        };
        const only = process.env.ONLY ? process.env.ONLY.split(',') : null, scenarios = { hostile, two, drafts, late, settings, service, sorting, selection, mishaps, carnet };
        if (only) { for (const name of only) { await scenarios[name]().then(() => console.log(name + ' OK'), e => console.error(name + ': ' + String(e.stack).slice(0, 700))); } } else
        await Promise.all([...Object.values(scenarios).map(f => f()), preview(1920, 1080), preview(820, 1180), wide(), narrow(), phone(), laptop()]);
        console.log(`Mailbox: OK (${checks} checks)`);
    } finally { await browser.close(); }
})().catch(e => { console.error(e); for (const p of running) { const said = p.log.split('\n').filter(l => l && !/(Accepted|Closing|Failed to poll event|started)$/.test(l)).slice(-15).join('\n'); if (said) { console.error(said); } } try { console.error(fs.readFileSync(path.join(dir, 'dovecot.log'), 'utf8').split('\n').filter(l => !/ Info: /.test(l)).slice(-15).join('\n')); } catch (x) { /* not started */ } process.exitCode = 1; })
    .finally(() => { for (const p of running) { p.kill(); } setTimeout(() => fs.rmSync(dir, { recursive: true, force: true }), 300); });
