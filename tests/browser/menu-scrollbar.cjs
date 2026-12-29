// The menu of the Panel scrolls with the ruby line of 3 px used on the shop dashboard screens.
// Run: node tests/browser/menu-scrollbar.cjs   (SHOTS=<folder> saves a picture)
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

const css = name => fs.readFileSync(path.resolve(__dirname, '../../public/assets/css/franchise-ui', name + '.css'), 'utf8');
const items = Array.from({ length: 60 }, (_, i) => `<li class="sidebar-item"><a class="sidebar-link" href="#"><span>Page ${i + 1}</span></a></li>`).join('');
const html = `<!doctype html><html lang="fr"><meta charset="utf-8"><style>${['tokens', 'ui', 'dashboard-shell'].map(css).join('')}</style>
<body class="fb-shell pdb"><div id="sidebar" class="active"><div class="sidebar-wrapper active"><div class="sidebar-menu"><ul class="menu">${items}</ul></div></div></div></body></html>`;

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined, args: ['--no-sandbox'], ignoreDefaultArgs: ['--hide-scrollbars'] });
    try {
        const page = await browser.newPage({ viewport: { width: 1366, height: 768 } });
        await page.setContent(html);
        const menu = await page.locator('.sidebar-menu').evaluate(n => ({ scrolls: n.scrollHeight > n.clientHeight, width: n.offsetWidth - n.clientWidth,
            thumb: getComputedStyle(n, '::-webkit-scrollbar-thumb').backgroundColor, ruby: getComputedStyle(document.body).getPropertyValue('--fb-primary').trim() }));
        if (process.env.SHOTS) await page.screenshot({ path: path.join(process.env.SHOTS, 'menu-scrollbar.png') });
        assert.ok(menu.scrolls, 'The menu is longer than the screen');
        assert.equal(menu.width, 3, 'A line of 3 px');
        assert.equal(menu.thumb, 'rgb(' + menu.ruby.match(/[0-9a-f]{2}/gi).map(h => parseInt(h, 16)).join(', ') + ')', 'In ruby');
        console.log('Menu scrollbar: 3 checks passed');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exit(1); });
