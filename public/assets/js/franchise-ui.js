/* Navigation only: no API requests or business-state storage. */
(() => {
    'use strict';
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    const mobile = window.matchMedia('(max-width:1199px)');
    const toggles = [...document.querySelectorAll('.fb-menu-toggle, .burger-btn')];
    const close = sidebar.querySelector('.fb-nav-close');
    let opener = null;
    function setOpen(open, restore = false) {
        sidebar.classList.toggle('active', open);
        document.body.classList.toggle('fb-nav-open', open && mobile.matches);
        toggles.forEach(button => button.setAttribute('aria-expanded', String(open)));
        sidebar.inert = !open;
        if (restore && opener) opener.focus();
    }
    toggles.forEach(button => button.addEventListener('click', event => {
        event.preventDefault();
        opener = button;
        const open = !sidebar.classList.contains('active');
        setOpen(open);
        if (open && mobile.matches) close?.focus();
    }));
    close?.addEventListener('click', () => setOpen(false, true));
    document.querySelector('.fb-nav-backdrop')?.addEventListener('click', () => setOpen(false, true));
    mobile.addEventListener('change', () => setOpen(!mobile.matches));
    setOpen(!mobile.matches);
    document.addEventListener('keydown', event => {
        if (!mobile.matches || !sidebar.classList.contains('active')) return;
        if (event.key === 'Escape') { setOpen(false, true); return; }
        if (event.key !== 'Tab') return;
        const items = [...sidebar.querySelectorAll('a[href],button,input')].filter(el => !el.disabled && el.getClientRects().length);
        const first = items[0], last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
    });
    const groups = [...sidebar.querySelectorAll('.has-sub')];
    const topLevelGroups = groups.filter(group => group.parentElement?.classList.contains('menu'));
    let searching = false;
    let groupsBeforeSearch = null;
    const storageKey = 'tfb.panel.sidebar.openSection';

    function setGroupOpen(group, open, remember = true) {
        const trigger = group.querySelector(':scope > .sidebar-link');
        const submenu = group.querySelector(':scope > .submenu');
        if (!trigger || !submenu) return;
        submenu.style.display = open ? 'block' : 'none';
        trigger.setAttribute('aria-expanded', String(open));
        group.classList.toggle('active', open);
        if (open && remember && !searching && topLevelGroups.includes(group)) {
            try { localStorage.setItem(storageKey, trigger.textContent.trim()); } catch (error) {}
        }
    }

    function closeOtherTopLevelGroups(openGroup) {
        topLevelGroups.forEach(group => {
            if (group !== openGroup) setGroupOpen(group, false, false);
        });
    }

    groups.forEach((group, index) => {
        const trigger = group.querySelector(':scope > .sidebar-link');
        const submenu = group.querySelector(':scope > .submenu');
        if (!trigger || !submenu) return;
        submenu.id ||= 'fb-nav-group-' + index;
        trigger.setAttribute('aria-controls', submenu.id);
        trigger.setAttribute('aria-expanded', 'false');
        submenu.style.display = 'none';
        trigger.addEventListener('click', event => {
            const href = trigger.getAttribute('href') || '#';
            if (href !== '#') return;
            event.preventDefault();
            const open = trigger.getAttribute('aria-expanded') !== 'true';
            if (open && !searching && topLevelGroups.includes(group)) closeOtherTopLevelGroups(group);
            setGroupOpen(group, open);
        });
    });

    // An entry with tabs points to its first tab; the tabs themselves decide which page is current.
    const leaves = [...sidebar.querySelectorAll('.menu a[href]:not([data-nav-tabbed]), [data-nav-extra] a[href]')].filter(link => !link.getAttribute('href').startsWith('#'));
    const path = window.location.pathname.replace(/\/$/, '');
    let best = null;
    const pageTab = new URLSearchParams(window.location.search).get('tab') || (/\/team\/manage$/.test(path) ? 'responsibility' : 'tournees');
    leaves.forEach(link => {
        const target = new URL(link.href);
        const href = target.pathname.replace(/\/$/, '');
        // Team and delivery links share a path; select the actual tab, including the default one.
        const linkTab = target.searchParams.get('tab');
        if (href === path && linkTab && linkTab !== pageTab) return;
        if ((href === path || (href && path.startsWith(href + '/'))) && (!best || href.length > new URL(best.href).pathname.replace(/\/$/, '').length)) best = link;
    });
    // A view of a shared page without an entry of its own keeps the page's first entry.
    best ||= leaves.find(link => new URL(link.href).pathname.replace(/\/$/, '') === path) || null;
    const tabList = best?.closest('.fb-nav-tab-list');
    if (tabList) {
        const currentTab = best;
        best = tabList.parentElement.querySelector(':scope > .sidebar-link');
        showPageTabs(tabList, currentTab, best.textContent.trim());
        // In the settings window the group title is only a title: the page itself is marked.
        if (tabList.closest('[data-nav-extra]')) best = currentTab;
    }
    if (best) {
        best.setAttribute('aria-current', 'page');
        best.closest('li')?.classList.add('active');
        let parent = best.parentElement;
        while (parent && parent !== sidebar) {
            if (parent.classList.contains('submenu')) {
                const group = parent.parentElement;
                if (topLevelGroups.includes(group)) closeOtherTopLevelGroups(group);
                setGroupOpen(group, true);
            }
            parent = parent.parentElement;
        }
        const scroller = sidebar.querySelector('.sidebar-menu');
        if (scroller) {
            const hiddenBy = best.getBoundingClientRect().bottom - scroller.getBoundingClientRect().bottom;
            if (hiddenBy > 0) scroller.scrollTop += hiddenBy + 60;
        }
    } else {
        try {
            const last = localStorage.getItem(storageKey);
            const group = topLevelGroups.find(item => item.querySelector(':scope > .sidebar-link')?.textContent.trim() === last);
            if (group) setGroupOpen(group, true, false);
        } catch (error) {}
    }

    function showPageTabs(list, current, label) {
        const header = document.querySelector('.fb-page-header');
        if (!header) return;
        const tabs = document.createElement('nav');
        tabs.className = 'fb-page-tabs';
        tabs.setAttribute('aria-label', label);
        list.querySelectorAll('a[href], [data-nav-soon]').forEach(link => {
            // A page still under construction is named but cannot be opened.
            const tab = document.createElement(link.matches('a') ? 'a' : 'span');
            if (link.matches('a')) tab.href = link.href;
            else { tab.className = 'is-soon'; tab.title = link.dataset.navSoon; }
            tab.textContent = link.textContent.trim();
            if (link === current) tab.setAttribute('aria-current', 'page');
            tabs.append(tab);
        });
        header.after(tabs);
        const active = tabs.querySelector('[aria-current]');
        if (active) tabs.scrollLeft = active.offsetLeft - tabs.offsetLeft - 24;
    }

    const search = sidebar.querySelector('[data-fb-nav-search]');
    const empty = sidebar.querySelector('[data-fb-nav-empty]');
    const menu = sidebar.querySelector('.menu');
    const normalize = value => value.toLocaleLowerCase().normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '').replace(/ł/g, 'l').trim();

    function filterNavigation() {
        const words = normalize(search.value).split(/\s+/).filter(Boolean);
        if (words.length && !searching) {
            groupsBeforeSearch = new Map(groups.map(group => [group,
                group.querySelector(':scope > .sidebar-link')?.getAttribute('aria-expanded') === 'true']));
        }
        searching = words.length > 0;
        function filterItem(item, parentLabel = '') {
            const link = item.querySelector(':scope > .sidebar-link');
            if (!link) return false;
            const label = parentLabel + ' ' + normalize(link.textContent);
            const tabs = item.querySelector(':scope > .fb-nav-tab-list');
            const children = [...((tabs || item.querySelector(':scope > .submenu'))?.children || [])];
            let visible;
            if (children.length) {
                // Visit every child, even after finding the first match.
                const matches = children.map(child => filterItem(child, label));
                visible = matches.some(Boolean);
                // Pages kept as tabs stay reachable by search.
                if (tabs) tabs.hidden = !searching;
                else if (searching) setGroupOpen(item, visible, false);
            } else {
                visible = !searching || words.every(word => label.includes(word));
            }
            item.hidden = !visible;
            return visible;
        }
        const entries = [...menu.children].filter(item => !item.classList.contains('fb-nav-heading'));
        const matches = entries.map(item => filterItem(item));
        menu.querySelectorAll('.fb-nav-heading').forEach(heading => {
            let item = heading.nextElementSibling, any = false;
            while (item && !item.classList.contains('fb-nav-heading')) { any ||= !item.hidden; item = item.nextElementSibling; }
            heading.hidden = !any;
        });
        if (empty) empty.hidden = !searching || matches.some(Boolean);
        if (!searching && groupsBeforeSearch) {
            groupsBeforeSearch.forEach((open, group) => setGroupOpen(group, open, false));
            groupsBeforeSearch = null;
        }
    }
    if (search && menu) {
        search.addEventListener('input', filterNavigation);
        search.addEventListener('search', filterNavigation);
        filterNavigation();
    }


    // Associate legacy sibling labels in migrated forms without altering payloads.
    document.querySelectorAll('.fb-ui .page-content input:not([type=hidden]), .fb-ui .page-content select, .fb-ui .page-content textarea').forEach((field, index) => {
        if (field.labels?.length || field.hasAttribute('aria-label')) return;
        const label = field.previousElementSibling;
        if (label?.tagName !== 'LABEL') return;
        field.id ||= 'fb-field-' + index;
        label.htmlFor = field.id;
    });
})();
