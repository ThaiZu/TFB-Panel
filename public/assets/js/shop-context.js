(() => {
    'use strict';
    const settings = document.currentScript.dataset;
    const root = new URL(settings.root.replace(/\/?$/, '/'), location.href);
    const checkUrl = new URL('shop-context', root);
    const fetchRaw = window.fetch.bind(window);
    const storageKey = 'panel-shop-context-change:' + root.pathname;
    const pendingXhr = new Set();
    let stale = false, dirty = false, switching = false, checking = false;

    function panelRequest(value) {
        const url = new URL(value, location.href);
        return url.origin === root.origin && url.pathname.startsWith(root.pathname);
    }

    function stalePage() {
        if (stale) return;
        stale = true;
        for (const xhr of pendingXhr) xhr.abort();
        if (!dirty) {
            location.replace(settings.home);
            return;
        }
        // Keep the old DOM available until the operator explicitly leaves the stale form.
        const dialog = document.createElement('dialog');
        const text = document.createElement('p');
        text.textContent = settings.changed;
        const link = document.createElement('a');
        link.className = 'btn btn-primary';
        link.href = settings.home;
        link.textContent = settings.open;
        dialog.append(text, link);
        dialog.addEventListener('cancel', event => event.preventDefault());
        document.body.append(dialog);
        dialog.showModal();
        link.focus();
    }

    function changedResponse(response) {
        const marker = response.headers.get('X-Panel-Context');
        return response.headers.has('X-Panel-Context-Changed') || (marker && marker !== settings.marker);
    }

    // Some legacy screens use fetch directly, others use XHR or native HTML forms.
    // Send the marker from the rendered document, never a marker from a newer tab.
    window.fetch = async (input, init) => {
        if (!panelRequest(input instanceof Request ? input.url : input)) return fetchRaw(input, init);
        if (stale) throw new DOMException('Stale shop context', 'AbortError');
        const headers = new Headers(init?.headers ?? (input instanceof Request ? input.headers : undefined));
        headers.set('X-Panel-Context', settings.marker);
        const response = await fetchRaw(input, {...init, headers});
        if (changedResponse(response)) stalePage();
        if (stale) throw new DOMException('Stale shop context', 'AbortError');
        return response;
    };

    const open = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function(method, url, ...args) {
        const result = open.call(this, method, url, ...args);
        if (panelRequest(url)) {
            if (stale) throw new DOMException('Stale shop context', 'AbortError');
            this.setRequestHeader('X-Panel-Context', settings.marker);
            pendingXhr.add(this);
            this.addEventListener('readystatechange', () => {
                if (this.readyState !== 2) return;
                const marker = this.getResponseHeader('X-Panel-Context');
                if (this.getResponseHeader('X-Panel-Context-Changed') || (marker && marker !== settings.marker)) stalePage();
            });
            this.addEventListener('loadend', () => pendingXhr.delete(this), {once:true});
        }
        return result;
    };

    function recordForm(event) {
        if (event.target.matches('input, select, textarea, [contenteditable="true"]') && !event.target.closest('[data-shop-selector]')) dirty = true;
    }
    document.addEventListener('input', recordForm, true);
    document.addEventListener('change', recordForm, true);
    function bindForm(form) {
        if (form.method.toUpperCase() === 'GET' || !panelRequest(form.action)) return;
        const field = form.elements.namedItem('_panel_context');
        if (field) return;
        const marker = document.createElement('input');
        marker.type = 'hidden';
        marker.name = '_panel_context';
        marker.value = settings.marker;
        form.append(marker);
    }
    // A native submit bypasses submit events. AJAX serialisation must keep its own payload shape.
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function() {
        if (stale) return;
        bindForm(this);
        return nativeSubmit.call(this);
    };
    window.addEventListener('submit', event => { if (!event.defaultPrevented) bindForm(event.target); });

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!panelRequest(form.action)) return;
        if (stale) {
            event.preventDefault();
            event.stopImmediatePropagation();
            return;
        }
        if (!form.closest('[data-shop-selector]')) return;
        event.preventDefault();
        if (switching || (dirty && !window.confirm(settings.discard))) return;
        switching = true;
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetchRaw(form.action, {
                method:'POST', body:new FormData(form), credentials:'same-origin',
                headers:{'Accept':'application/json','X-Panel-Context':settings.marker}
            });
            if (!response.ok) {
                switching = false;
                await verify();
                if (!stale) window.alert(response.status === 403 ? settings.denied : settings.error);
                return;
            }
            const {context} = await response.json();
            if (!context?.marker) throw new Error('Missing shop context');
            try { localStorage.setItem(storageKey, context.marker); } catch {}
            location.replace(settings.home);
        } catch {
            switching = false;
            await verify();
            if (!stale) window.alert(settings.error);
        }
        finally { switching = false; button.disabled = false; }
    }, true);

    // Events contain only a hint. The session endpoint supplies the authoritative shop and epoch.
    async function verify() {
        if (stale || switching || checking || document.hidden) return;
        checking = true;
        try {
            const response = await fetchRaw(checkUrl, {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}});
            if (response.redirected || response.status === 401) { stalePage(); return; }
            if (response.ok && (await response.json()).context?.marker !== settings.marker) stalePage();
        } catch { /* Offline writes still require the original marker on the server. */ }
        finally { checking = false; }
    }
    window.addEventListener('storage', event => { if (event.key === storageKey) void verify(); });
    window.addEventListener('pageshow', event => { if (event.persisted) void verify(); });
    if (settings.supervisor === '1') window.setInterval(verify, 60000);
    window.addEventListener('focus', verify);
    document.addEventListener('visibilitychange', verify);
})();
