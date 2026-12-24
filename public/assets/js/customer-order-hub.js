(() => {
    const cards = [...document.querySelectorAll('[data-order-filter]')];
    const rows = [...document.querySelectorAll('[data-order-state]')];
    const search = document.getElementById('order-search');
    const empty = document.getElementById('order-filter-empty');
    const sourceInputs = [...document.querySelectorAll('[data-order-source]')];
    if (!cards.length || !search || !empty) return;
    let status = cards.find(card => card.getAttribute('aria-current') === 'true')?.dataset.orderFilter || 'orders';
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[łŁ]/g, 'l').toLocaleLowerCase();
    const setHidden = (element, hidden) => {
        element.hidden = hidden;
        if (hidden) element.style.setProperty('display', 'none', 'important');
        else element.style.removeProperty('display');
    };
    const selectedSources = () => sourceInputs.filter(input => input.getAttribute('aria-pressed') === 'true').map(input => input.value);
    const setSources = values => sourceInputs.forEach(input => { input.setAttribute('aria-pressed', String(values.includes(input.value))); });
    const sourcesFromLocation = () => {
        const value = new URL(location.href).searchParams.get('sources');
        return value === null ? ['webshop', 'internal'] : value.split(',').filter(source => ['webshop', 'internal'].includes(source));
    };
    const syncLocation = (method = 'replaceState') => {
        const url = new URL(location.href);
        url.searchParams.set('status', status);
        url.searchParams.set('sources', selectedSources().join(','));
        history[method](null, '', url);
    };
    const matchesState = (row, key) => key === 'orders' ? row.dataset.orderState !== 'unpaid' : row.dataset.orderState === key;
    const render = () => {
        const term = normalize(search.value.trim());
        const sources = selectedSources();
        rows.forEach(row => {
            const matchesStatus = matchesState(row, status);
            const matchesSource = sources.includes(row.dataset.orderChannel || 'internal');
            setHidden(row, !matchesStatus || !matchesSource || !normalize(row.dataset.orderSearch).includes(term));
            const detail = document.getElementById('order-details-' + row.dataset.orderRow);
            if (detail) setHidden(detail, row.hidden || row.querySelector('[data-order-toggle]')?.getAttribute('aria-expanded') !== 'true');
        });
        // The tiles follow the selected sources, not the search: they count what the list holds.
        const countOf = key => rows.filter(row => sources.includes(row.dataset.orderChannel || 'internal') && matchesState(row, key)).length;
        cards.forEach(card => {
            card.setAttribute('aria-current', String(card.dataset.orderFilter === status));
            card.querySelector('strong').textContent = String(countOf(card.dataset.orderFilter));
        });
        document.querySelectorAll('[data-hub-status]').forEach(input => { input.value = status; });
        document.querySelectorAll('[data-hub-sources]').forEach(input => { input.value = sources.join(','); });
        // The printed lists take the filters on screen. Unpaid online orders are not to be prepared: nothing to print.
        document.querySelectorAll('[data-order-print]').forEach(control => {
            control.hidden = status === 'unpaid';
            control.querySelectorAll('a').forEach(link => {
                const url = new URL(link.href);
                url.searchParams.set('status', status);
                url.searchParams.set('sources', sources.join(','));
                link.href = url.href;
            });
        });
        empty.hidden = rows.some(row => !row.hidden);
        document.querySelectorAll('[data-unpaid-notice]').forEach(notice => { notice.hidden = status === 'unpaid' || countOf('unpaid') === 0; });
    };
    cards.forEach(card => card.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        status = card.dataset.orderFilter;
        syncLocation('pushState');
        render();
    }));
    window.addEventListener('popstate', () => {
        const requested = new URL(location.href).searchParams.get('status') || 'orders';
        status = cards.some(card => card.dataset.orderFilter === requested) ? requested : 'orders';
        setSources(sourcesFromLocation());
        render();
    });
    rows.forEach(row => row.addEventListener('click', event => {
        const toggle = row.querySelector('[data-order-toggle]');
        if (!toggle || (event.target.closest('button, a, input, form, [data-bs-toggle="tooltip"]') && !event.target.closest('[data-order-toggle]'))) return;
        const detail = document.getElementById(toggle.dataset.orderToggle);
        if (!detail) return;
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', String(open));
        setHidden(detail, !open);
    }));
    search.addEventListener('input', render);
    sourceInputs.forEach(input => input.addEventListener('click', () => {
        input.setAttribute('aria-pressed', String(input.getAttribute('aria-pressed') !== 'true'));
        syncLocation('pushState');
        render();
    }));
    render();
})();

(() => {
    const form = document.querySelector('[data-order-date-filter]');
    const from = document.getElementById('dashboard-date-from');
    const to = document.getElementById('dashboard-date-to');
    if (!form || !from || !to) return;
    const format = value => value.toISOString().slice(0, 10);
    const showLoading = () => {
        if (!window.Swal) return;
        Swal.fire({
            title: form.dataset.loadingLabel || 'Loading orders…',
            allowEscapeKey: false,
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => Swal.showLoading(),
        });
    };
    form.addEventListener('submit', showLoading);
    document.querySelectorAll('[data-order-date-preset]').forEach(button => button.addEventListener('click', () => {
        const today = new Date();
        const start = new Date(today.getFullYear(), today.getMonth(), today.getDate());
        let end = new Date(start);
        if (button.dataset.orderDatePreset === 'week') {
            const offset = (start.getDay() + 6) % 7;
            start.setDate(start.getDate() - offset);
            end = new Date(start); end.setDate(end.getDate() + 6);
        } else if (button.dataset.orderDatePreset === 'month') {
            start.setDate(1);
            end = new Date(start.getFullYear(), start.getMonth() + 1, 0);
        }
        from.value = format(start);
        to.value = format(end);
        form.requestSubmit();
    }));
})();
