(() => {
    'use strict';
    const dialog = document.getElementById('shop-task-reminder');
    if (!dialog || dialog.dataset.initialized) return;
    dialog.dataset.initialized = 'true';
    let generation = 0, request;
    const close = () => { if (dialog.open) dialog.close(); };
    dialog.querySelector('[data-task-dismiss]').addEventListener('click', close);
    async function check() {
        const current = ++generation;
        request?.abort();
        close();
        const controller = new AbortController();
        request = controller;
        const timer = setTimeout(() => controller.abort(), 6500);
        try {
            const response = await fetch(dialog.dataset.endpoint, { credentials:'same-origin', cache:'no-store', redirect:'error', headers:{Accept:'application/json'}, signal:controller.signal });
            if (!response.ok) return;
            const result = await response.json(), data = result.data;
            if (current !== generation || !result.success || !data || !Number.isInteger(data.count) || data.count < 1 || !Array.isArray(data.tasks) || data.tasks.length !== data.count || !(Date.parse(data.valid_until) > Date.now())) return;
            const rows = document.createDocumentFragment();
            for (const task of data.tasks) {
                if (typeof task.name !== 'string' || typeof task.due !== 'string') return;
                const row = document.createElement('tr');
                for (const text of [task.name, task.due]) { const cell = document.createElement('td'); cell.textContent = text; row.append(cell); }
                rows.append(row);
            }
            dialog.querySelector('[data-task-list]').replaceChildren(rows);
            dialog.querySelector('[data-task-count]').textContent = String(data.count);
            dialog.showModal();
            dialog.querySelector('[data-task-dismiss]').focus();
        } catch (_) { /* A reminder must not prevent work when its API is unavailable. */ }
        finally { clearTimeout(timer); }
    }
    window.addEventListener('pagehide', () => { generation++; request?.abort(); close(); });
    // Normal navigation creates a fresh document; restored history pages need a fresh snapshot too.
    window.addEventListener('pageshow', event => { if (event.persisted) check(); });
    window.addEventListener('panel:navigation-start', () => { generation++; request?.abort(); close(); });
    window.addEventListener('panel:navigation-complete', check);
    window.addEventListener('popstate', event => { if (!event.state?.pjax) check(); });
    check();
})();
