// Boutique en ligne — quantité disponible (views/webshop-stock/index.twig).
// Le tableau est rendu par le serveur : ce script ne fait que filtrer, écrire et
// tenir les compteurs à jour. Une ligne écrit la quantité DISPONIBLE ; le serveur
// reçoit le stock physique correspondant (disponible + réservé), en absolu, pour
// qu'une valeur affichée périmée ne fabrique pas d'écart.
(() => {
    const root = document.querySelector('[data-webshop-stock]');
    if (!root) return;

    const base = root.dataset.root || '';
    const csrf = root.dataset.csrf || '';
    const t = JSON.parse(root.dataset.labels || '{}');
    const rows = [...root.querySelectorAll('tr[data-row]')];
    const search = root.querySelector('[data-search]');
    const empty = root.querySelector('[data-empty]');
    const channels = [...root.querySelectorAll('[data-channel]')];
    const counters = new Map([...document.querySelectorAll('[data-count]')].map(node => [node.dataset.count, node]));
    const ICONS = { live: 'bi-check-lg', low: 'bi-arrow-down', out: 'bi-x-lg', untracked: 'bi-exclamation-lg' };
    const plain = text => String(text || '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();
    const number = value => {
        const amount = Number(value);
        return Number.isFinite(amount) ? String(Math.round(amount * 10000) / 10000) : '';
    };
    const say = (ok, key) => window.showSnack?.(ok, t[key] || t.failed || key);

    let channel = channels.length ? 'collect' : null;
    let thresholdsOff = !root.querySelector('[data-threshold-input]');

    /* ── État d'une ligne ─────────────────────────────────────────────── */
    const stateOf = row => {
        const input = row.querySelector('[data-available]');
        // Produit au poids ou jamais compté : l'état vient du serveur, pas d'un champ.
        if (!input) return row.dataset.tracked === '1' ? row.querySelector('[data-state]').dataset.status : 'untracked';
        const available = Number(input.value);
        if (input.value === '' || !Number.isFinite(available)) return 'untracked';
        if (available <= 0) return 'out';
        const limit = row.dataset.threshold === '' ? null : Number(row.dataset.threshold);
        return limit !== null && Number.isFinite(limit) && available <= limit ? 'low' : 'live';
    };

    const paint = row => {
        const badge = row.querySelector('[data-state]');
        const state = stateOf(row);
        badge.dataset.status = state;
        badge.replaceChildren(
            Object.assign(document.createElement('i'), { className: 'bi ' + ICONS[state] }),
            document.createTextNode(t['state_' + state] || ''),
        );
        badge.firstChild.setAttribute('aria-hidden', 'true');
    };

    const tally = () => {
        const visible = rows.filter(row => !row.hidden);
        const counts = { live: 0, low: 0, out: 0, untracked: 0, reserved: 0 };
        visible.forEach(row => {
            counts[row.querySelector('[data-state]').dataset.status]++;
            counts.reserved += Number(row.dataset.reserved) || 0;
        });
        counters.forEach((node, key) => {
            node.textContent = key === 'reserved' ? number(counts.reserved) : String(counts[key]);
            node.toggleAttribute('data-zero', key !== 'reserved' && counts[key] === 0);
        });
    };

    /* ── Filtres : un canal à la fois, la recherche par-dessus ────────── */
    const apply = () => {
        const term = plain(search?.value);
        let shown = 0;
        rows.forEach(row => {
            const inChannel = !channel || row.dataset[channel] === '1';
            const found = !term || plain(row.dataset.name).includes(term);
            row.hidden = !(inChannel && found);
            if (!row.hidden) shown++;
        });
        if (empty) empty.hidden = shown !== 0;
        tally();
    };

    search?.addEventListener('input', apply);
    channels.forEach(button => button.addEventListener('click', () => {
        channel = button.dataset.channel;
        channels.forEach(other => other === button
            ? other.setAttribute('aria-current', 'page')
            : other.removeAttribute('aria-current'));
        apply();
    }));

    /* ── Écritures ────────────────────────────────────────────────────── */
    const send = async (path, payload) => {
        const response = await fetch(base + path, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...payload, _csrf: csrf }),
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok || body.success !== true) {
            const error = new Error(body.reason || 'failed');
            error.status = response.status;
            throw error;
        }
        return body.data || {};
    };

    const saveQuantity = async (row, input) => {
        const value = input.value.trim();
        if (value === '' || !/^\d{1,8}(\.\d{1,4})?$/.test(value)) { revert(row, input); return; }
        if (value === input.dataset.saved) return;
        const expected = JSON.parse(row.dataset.expected || '{}');
        // La clé survit à un envoi incertain : un second essai ne compte pas deux fois.
        input.dataset.key = input.dataset.key || crypto.randomUUID();
        input.setAttribute('aria-busy', 'true');
        input.readOnly = true;
        try {
            const product = await send('/products/webshop-stock/' + row.dataset.row, {
                available: value, reserved: row.dataset.reserved || '0',
                ...expected, idempotency_key: input.dataset.key,
            });
            const reserved = Number(product.reserved_quantity ?? row.dataset.reserved) || 0;
            row.dataset.reserved = String(reserved);
            row.dataset.expected = JSON.stringify({
                expected_in_stock: String(product.in_stock ?? ''),
                expected_initialized_at: product.inventory_initialized_at ?? expected.expected_initialized_at,
                expected_movement_id: String(product.last_movement_id ?? expected.expected_movement_id),
            });
            const available = Math.max(0, Number(product.in_stock ?? 0) - reserved);
            input.value = product.in_stock === undefined ? value : number(available);
            input.dataset.saved = input.value;
            delete input.dataset.key;
            delete input.dataset.dirty;
            const cell = row.querySelector('[data-reserved-cell]');
            if (cell) cell.textContent = number(reserved);
            row.dataset.tracked = '1';
            paint(row);
            tally();
            say(true, 'saved');
        } catch (error) {
            // 4xx : la valeur envoyée est refusée, on rend la main sur l'état connu.
            // 5xx ou réseau : l'écriture est incertaine, on garde la saisie ET la clé.
            if (error.status && error.status < 500) { delete input.dataset.key; revert(row, input); }
            say(false, error.message);
            if (error.status === 409) input.dataset.dirty = '';
        } finally {
            input.removeAttribute('aria-busy');
            input.readOnly = false;
        }
    };

    const revert = (row, input) => {
        const expected = JSON.parse(row.dataset.expected || '{}');
        const stock = Number(expected.expected_in_stock);
        const reserved = Number(row.dataset.reserved) || 0;
        input.value = Number.isFinite(stock) ? number(Math.max(0, stock - reserved)) : '';
        input.dataset.saved = input.value;
        delete input.dataset.dirty;
        paint(row);
        tally();
    };

    const saveThreshold = async (row, input) => {
        const value = input.value.trim();
        if (value !== '' && !/^\d{1,6}$/.test(value)) { input.value = row.dataset.threshold; return; }
        if (value === row.dataset.threshold) return;
        input.setAttribute('aria-busy', 'true');
        try {
            const result = await send('/products/webshop-stock/' + row.dataset.row + '/threshold', { min: value });
            row.dataset.threshold = result.min === null || result.min === undefined ? '' : String(result.min);
            input.value = row.dataset.threshold;
            paint(row);
            tally();
            say(true, 'saved');
        } catch (error) {
            input.value = row.dataset.threshold;
            if (error.message === 'threshold_unavailable') disableThresholds();
            else say(false, error.message);
        } finally {
            input.removeAttribute('aria-busy');
        }
    };

    // Le champ existe mais TF Buddy ne sert pas encore le seuil : on le gèle et on le dit,
    // plutôt que de laisser croire à un réglage enregistré.
    const disableThresholds = () => {
        if (thresholdsOff) return;
        thresholdsOff = true;
        root.querySelectorAll('[data-threshold-input]').forEach(input => { input.disabled = true; });
        const note = root.querySelector('[data-threshold-note]') || root.querySelector('.fb-toolbar').insertAdjacentElement('afterend', Object.assign(document.createElement('p'), { className: 'ws-note' }));
        note.textContent = t.threshold_unavailable || '';
        note.hidden = false;
    };

    /* ── Saisie ───────────────────────────────────────────────────────── */
    root.addEventListener('input', event => {
        const input = event.target.closest('[data-available]');
        if (!input) return;
        input.dataset.dirty = '';
        paint(input.closest('tr'));
        tally();
    });

    root.addEventListener('change', event => {
        const row = event.target.closest('tr[data-row]');
        if (!row) return;
        if (event.target.matches('[data-available]')) saveQuantity(row, event.target);
        if (event.target.matches('[data-threshold-input]')) saveThreshold(row, event.target);
    });

    root.addEventListener('keydown', event => {
        if (event.key !== 'Enter' || !event.target.matches('.ws-input')) return;
        event.preventDefault();
        event.target.blur();
    });

    // Établir : un seul clic ouvre la saisie, le focus suit, la valeur tapée est le comptage.
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-establish]');
        if (!button) return;
        const row = button.closest('tr[data-row]');
        const input = Object.assign(document.createElement('input'), {
            className: 'form-control ws-input', type: 'number', min: '0', step: '0.0001', value: '',
        });
        input.inputMode = 'decimal';
        input.dataset.available = '';
        input.setAttribute('aria-label', (t.available || '') + ' — ' + (row.dataset.name || ''));
        button.replaceWith(input);
        input.focus();
    });

    rows.forEach(row => {
        const input = row.querySelector('[data-available]');
        if (input) input.dataset.saved = input.value;
    });
    apply();
})();
