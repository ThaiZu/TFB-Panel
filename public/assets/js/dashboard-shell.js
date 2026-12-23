/* New Panel shell: menu groups, settings window, search and notification panels.
 * Opening, filtering and marking the menu stay in franchise-ui.js. */
(() => {
    'use strict';
    const bar = document.querySelector('[data-pdb-bar]');
    const sidebar = document.getElementById('sidebar');
    if (!bar || !sidebar) return;
    const root = bar.dataset.root, shop = bar.dataset.shop, t = JSON.parse(bar.dataset.labels);
    const node = (tag, text = '', className = '') => {
        const element = document.createElement(tag);
        if (text) element.textContent = text;
        if (className) element.className = className;
        return element;
    };
    const stored = (storage, key) => { try { return JSON.parse(storage.getItem(key)); } catch (error) { return null; } };
    const store = (storage, key, value) => { try { storage.setItem(key, JSON.stringify(value)); } catch (error) {} };

    // --- Page title: pages without a heading take the name of their menu entry.
    const slot = bar.querySelector('[data-pdb-title]');
    if (!slot.childElementCount) {
        const entry = sidebar.querySelector('.menu .sidebar-link[aria-current]') || sidebar.querySelector('[data-nav-extra] [aria-current]');
        slot.append(node('h1', (entry?.querySelector('span') || entry)?.textContent.trim() || document.title));
    }

    // --- Menu groups. The first group and the group of the current page start open; other choices are remembered.
    const menu = sidebar.querySelector('.menu');
    const groupKey = 'tfb.panel.dashboard.groups';
    const choices = stored(localStorage, groupKey) || {};
    menu.querySelectorAll('[data-pdb-group]').forEach((button, index) => {
        const items = [];
        for (let item = button.parentElement.nextElementSibling; item && !item.classList.contains('fb-nav-heading'); item = item.nextElementSibling) items.push(item);
        const current = items.some(item => item.querySelector('[aria-current=page]'));
        const fold = open => {
            button.setAttribute('aria-expanded', String(open));
            items.forEach(item => item.toggleAttribute('data-folded', !open));
        };
        fold(current || (choices[button.dataset.pdbGroup] ?? index === 0));
        button.addEventListener('click', () => {
            const open = button.getAttribute('aria-expanded') !== 'true';
            fold(open);
            choices[button.dataset.pdbGroup] = open;
            store(localStorage, groupKey, choices);
        });
    });
    // The current entry must stay visible: groups may just have been opened above it.
    const active = menu.querySelector('.sidebar-link[aria-current=page]'), scroller = sidebar.querySelector('.sidebar-menu');
    if (active && scroller) {
        const hiddenBy = active.getBoundingClientRect().bottom - scroller.getBoundingClientRect().bottom;
        if (hiddenBy > 0) scroller.scrollTop += hiddenBy + 60;
    }
    // The delivery page changes view without loading a new page.
    document.addEventListener('click', event => {
        const tab = event.target.closest?.('[data-hub-tab]')?.dataset.hubTab;
        if (!tab) return;
        const link = menu.querySelector('[data-nav-url$="delivery-routes?tab=' + (tab === 'routes' ? 'tournees' : tab) + '"]') || menu.querySelector('[data-nav-url="/offices"][data-nav-tabbed]');
        if (!link) return;
        menu.querySelectorAll('[aria-current]').forEach(item => item.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'page');
    });

    // --- Menu search: Enter opens the first page found; the last line searches the shop.
    const pageSearch = sidebar.querySelector('[data-fb-nav-search]'), searchShop = sidebar.querySelector('[data-pdb-search-shop]');
    pageSearch.addEventListener('input', () => {
        const query = pageSearch.value.trim();
        menu.classList.toggle('is-searching', query !== '');
        searchShop.hidden = query.length < 2;
        searchShop.querySelector('b').textContent = t.search_shop.replace('%s', () => query);
    });
    pageSearch.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || !pageSearch.value.trim()) return;
        event.preventDefault();
        const found = [...menu.querySelectorAll('a[href]')].filter(link => link.getClientRects().length && !link.matches('[data-nav-tabbed]'))[0]
            || [...menu.querySelectorAll('a[href]')].find(link => link.getClientRects().length);
        if (found) found.click(); else if (!searchShop.hidden) searchShop.click();
    });
    searchShop.addEventListener('click', () => {
        const query = pageSearch.value.trim();
        if (document.body.classList.contains('fb-nav-open')) sidebar.querySelector('.fb-nav-close').click();
        openPanel('search');
        input.value = query;
        search();
    });

    // --- Assistant: the entry of the menu opens the assistant of the Panel.
    sidebar.querySelector('[data-pdb-assistant]')?.addEventListener('click', () => {
        if (document.body.classList.contains('fb-nav-open')) sidebar.querySelector('.fb-nav-close').click();
        document.querySelector('[data-fb-assistant-toggle]')?.click();
    });

    // --- Windows: settings, search, notifications. One at a time, closed by Escape or a click outside.
    const windows = {
        search: {button: bar.querySelector('[data-pdb-open=search]'), panel: document.getElementById('pdb-search')},
        notes: {button: bar.querySelector('[data-pdb-open=notes]'), panel: document.getElementById('pdb-notes')},
        settings: {button: sidebar.querySelector('[data-pdb-settings]'), panel: document.getElementById('pdb-settings')},
    };
    const input = windows.search.panel.querySelector('input');
    function closePanels(restore = false) {
        Object.values(windows).forEach(({button, panel}) => {
            if (panel.hidden) return;
            panel.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            if (restore) button.focus();
        });
    }
    function openPanel(name) {
        closePanels();
        const {button, panel} = windows[name];
        panel.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        if (name === 'search') { input.focus(); input.select(); }
        else (panel.querySelector('a[href],button'))?.focus({preventScroll: true});
    }
    Object.entries(windows).forEach(([name, {button, panel}]) => button.addEventListener('click', () => panel.hidden ? openPanel(name) : closePanels(true)));
    windows.settings.panel.querySelector('[data-pdb-close]').addEventListener('click', () => closePanels(true));
    if (windows.settings.panel.querySelector('[aria-current]')) windows.settings.button.classList.add('is-active');
    document.addEventListener('pointerdown', event => {
        if (!event.target.closest('.pdb-panel,.pdb-settings,[data-pdb-open],[data-pdb-settings],[data-pdb-search-shop]')) closePanels();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && Object.values(windows).some(item => !item.panel.hidden)) { event.stopPropagation(); closePanels(true); return; }
        const typing = event.target.closest?.('input,textarea,select,[contenteditable]');
        if (event.key === '/' && !typing && !event.ctrlKey && !event.metaKey && !event.altKey && !document.querySelector('.modal.show,dialog[open]')) {
            event.preventDefault();
            openPanel('search');
        }
    }, true);

    // --- Shop search: customers, offers, receipts.
    const message = windows.search.panel.querySelector('[data-pdb-message]'), results = windows.search.panel.querySelector('[data-pdb-results]');
    const kinds = windows.search.panel.querySelector('.pdb-kinds');
    let timer = null, request = null, groups = {}, kind = 'all';
    const say = text => { message.textContent = text; message.hidden = !text; };
    function showResults() {
        const list = groups[kind]?.results || [];
        kinds.hidden = !(groups.all?.results || []).length;
        kinds.replaceChildren(...['all', 'client', 'offer', 'transaction'].map(name => {
            const count = (groups[name]?.results || []).length;
            const button = node('button', (name === 'all' ? t.all : t['type_' + name]) + ' ' + count);
            button.type = 'button';
            button.disabled = !count;
            button.setAttribute('aria-pressed', String(name === kind));
            button.addEventListener('click', () => { kind = name; showResults(); });
            return button;
        }));
        results.replaceChildren(...list.map(item => {
            const line = node('li'), link = node('a'), text = node('span');
            link.href = root + (item.url || '#');
            text.append(node('b', item.title || '#' + item.id));
            if (item.subtitle) text.append(node('small', item.subtitle));
            link.append(text, node('em', t['type_' + item.type] || ''));
            line.append(link);
            return line;
        }));
        say(list.length ? '' : t.search_none);
    }
    async function search() {
        clearTimeout(timer);
        request?.abort();
        const query = input.value.trim();
        if (query.length < 2) { groups = {}; kinds.hidden = true; results.replaceChildren(); say(t.search_hint); return; }
        const current = request = new AbortController();
        say(t.search_running);
        try {
            const response = await fetch(root + '/ajax/search?q=' + encodeURIComponent(query), {credentials: 'same-origin', headers: {Accept: 'application/json'}, signal: current.signal});
            if (!response.ok) throw new Error('HTTP ' + response.status);
            const payload = await response.json();
            groups = (payload.data || payload).groups || {};
            kind = 'all';
            showResults();
        } catch (error) {
            if (current.signal.aborted) return;
            groups = {};
            kinds.hidden = true;
            results.replaceChildren();
            say(t.search_error);
        }
    }
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 250); });
    windows.search.panel.addEventListener('keydown', event => {
        const links = [...results.querySelectorAll('a')];
        if (event.key === 'Enter' && event.target === input) { event.preventDefault(); if (links.length) links[0].click(); else search(); return; }
        if (!['ArrowDown', 'ArrowUp'].includes(event.key) || !links.length) return;
        event.preventDefault();
        const next = links.indexOf(document.activeElement) + (event.key === 'ArrowDown' ? 1 : -1);
        (next < 0 ? input : links[Math.min(next, links.length - 1)]).focus();
    });

    // --- Notifications. Messages are shown as text; HTML sent by the office is reduced to its words.
    const count = bar.querySelector('[data-pdb-count]'), notes = windows.notes.panel.querySelector('[data-pdb-notes]');
    const plain = html => {
        const page = new DOMParser().parseFromString(String(html || '').replace(/<br\s*\/?>|<\/(p|div|li)>/gi, '\n'), 'text/html');
        return page.body.textContent.replace(/\n{2,}/g, '\n').trim();
    };
    const safeUrl = url => /^(\/(?!\/)|https?:\/\/)/i.test(url || '') ? url : null;
    function notifications(list) {
        const read = getReadNotifications(), unread = (Array.isArray(list) ? list : []).filter(item => !read.includes(item.id));
        count.textContent = unread.length;
        count.hidden = !unread.length;
        windows.notes.panel.querySelector('[data-pdb-unread]').textContent = unread.length ? t.n_unread.replace('%s', unread.length) : '';
        windows.notes.panel.querySelector('[data-pdb-none]').hidden = unread.length > 0;
        notes.replaceChildren(...unread.map(item => {
            const line = node('li'), actions = node('div'), url = safeUrl(item.action_url);
            const urgent = ['urgent', 'danger'].includes(item.priority), important = item.priority === 'warning';
            const title = node('b', (urgent ? t.n_urgent + ' · ' : important ? t.n_important + ' · ' : '') + (item.title || ''));
            title.className = urgent ? 'is-danger' : important ? 'is-warning' : item.priority === 'success' ? 'is-ok' : '';
            line.append(title, node('p', plain(item.message)));
            if (url) {
                const link = node('a', (item.action_label || t.n_open) + ' ›');
                link.href = url;
                link.addEventListener('click', event => handleNotificationClick(item.id, url, event));
                actions.append(link);
            }
            const done = node('button', t.n_read);
            done.type = 'button';
            done.addEventListener('click', () => {
                markNotificationAsRead(item.id);
                markNotificationAsReadServer(item.id);
                notifications(list);
                (notes.querySelector('button') || windows.notes.button).focus();
            });
            actions.append(done);
            line.append(actions);
            return line;
        }));
    }
    window.PanelDashboard = {notifications};

    // --- Online payments: the third state of the bar. Read once every ten minutes for this shop.
    const payment = document.getElementById('pdb-payment-status'), paymentKey = 'tfb.panel.dashboard.payments.' + shop;
    function showPayment(state) {
        payment.textContent = {ok: t.s_pay_ok, warning: t.s_pay_todo}[state] || t.s_unknown;
        payment.className = 'navbar-status-' + (state || 'muted');
    }
    const known = stored(sessionStorage, paymentKey);
    if (known && Date.now() - known.at < 600000) showPayment(known.state);
    else fetch(root + '/ajax/webshop/payments/status', {credentials: 'same-origin', headers: {Accept: 'application/json'}})
        .then(response => response.ok ? response.json() : null)
        .then(payload => {
            const data = payload?.success ? payload.data : null;
            const state = !data ? null : data.charges_enabled && data.payouts_enabled ? 'ok' : 'warning';
            showPayment(state);
            if (state) store(sessionStorage, paymentKey, {at: Date.now(), state});
        })
        .catch(() => showPayment(null));
})();
