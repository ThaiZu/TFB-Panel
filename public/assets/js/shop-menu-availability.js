(() => {
    'use strict';

    const card = document.querySelector('#shop-menu-availability');
    if (!card) return;
    const form = card.querySelector('form');
    const fieldset = form.querySelector('fieldset');
    const days = [...fieldset.querySelectorAll('input[type=checkbox]')];
    const save = form.querySelector('button[type=submit]');
    const retry = form.querySelector('[data-reload]');
    const notice = card.querySelector('[data-notice]');
    let loaded = false;

    async function update(write = false) {
        const options = { cache: 'no-store', headers: { Accept: 'application/json' } };
        if (write) {
            options.method = 'PUT';
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify({
                _csrf: card.dataset.csrf,
                menu_available_days: days.filter(day => day.checked).map(day => Number(day.value)),
            });
        }
        fieldset.disabled = save.disabled = retry.disabled = true;
        notice.classList.remove('text-danger');
        notice.textContent = card.dataset.loading;
        try {
            const response = await fetch(card.dataset.endpoint, options);
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.data?.menu_available_days)) {
                throw new Error('Menu availability request failed');
            }
            const selected = new Set(result.data.menu_available_days);
            for (const day of days) day.checked = selected.has(Number(day.value));
            loaded = true;
            notice.textContent = write ? card.dataset.saved : '';
        } catch {
            notice.classList.add('text-danger');
            notice.textContent = card.dataset.error;
        } finally {
            fieldset.disabled = save.disabled = !loaded;
            retry.hidden = loaded;
            retry.disabled = false;
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (loaded && !save.disabled) update(true);
    });
    retry.addEventListener('click', () => update());
    update();
})();
