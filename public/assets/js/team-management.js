(() => {
    const init = () => {
        const root = document.getElementById('team-map');
        if (!root) return;
        const {map, copy, csrf} = JSON.parse(document.getElementById('tm-data').textContent);
        const people = new Map(map.employees.map(person => [person.id, person]));
        const sectors = new Map(map.sectors.map(sector => [sector.id, sector]));
        const products = new Map(map.sectors.flatMap(sector => sector.products).map(product => [product.id, product]));
        const rows = [...document.querySelectorAll('.tm-person-row')];
        const detail = document.getElementById('tm-detail');
        const editSelected = document.getElementById('tm-edit-selected');
        const sectorFilter = document.getElementById('tm-sector');
        const search = document.getElementById('tm-search');
        const node = (tag, text, className) => {
            const element = document.createElement(tag);
            if (text !== undefined) element.textContent = text;
            if (className) element.className = className;
            return element;
        };
        let selected = people.has(Number(root.dataset.selected)) ? Number(root.dataset.selected) : map.employees[0]?.id;
        const showPerson = id => {
            const person = people.get(id);
            if (!person) { detail.replaceChildren(node('div', copy.select_employee, 'fb-card-body')); return; }
            selected = id;
            rows.forEach(row => {
                const active = Number(row.dataset.person) === id;
                row.classList.toggle('is-selected', active);
                row.querySelector('.tm-person').setAttribute('aria-pressed', String(active));
            });
            const url = new URL(window.location.href);
            url.searchParams.set('employee', String(id));
            window.history.replaceState(null, '', url);
            const body = node('div', undefined, 'fb-card-body');
            const head = node('div', undefined, 'tm-detail-head');
            head.append(node('span', person.name.slice(0, 1).toLocaleUpperCase(), 'tm-avatar'), node('h2', person.name));
            body.append(head, node('h3', copy.scope));
            if (!person.workstations.length) body.append(node('p', copy.no_workstations, 'tm-note'));
            person.workstations.forEach(station => {
                const sector = sectors.get(station.sector_id);
                const flow = node('div', undefined, 'tm-flow');
                flow.append(node('div', station.name, 'tm-flow-node'), node('span', '↓', 'tm-flow-arrow'),
                    node('div', sector?.name || (station.sector_id ? copy.no_catalog_products : copy.no_sector), 'tm-flow-node'));
                if (sector) flow.append(node('span', '↓', 'tm-flow-arrow'), node('div', copy.products_count.replace('{count}', sector.products.length), 'tm-flow-node'));
                body.append(flow);
            });
            body.append(node('h3', copy.employee_products));
            const list = node('ul', undefined, 'tm-product-list');
            person.product_ids.forEach(productId => {
                const product = products.get(productId);
                if (product) list.append(node('li', product.name));
            });
            if (!list.children.length) body.append(node('p', copy.no_employee_products, 'tm-note'));
            else body.append(list);
            const actions = node('div', undefined, 'tm-detail-actions');
            const edit = node('button', copy.edit_assignments, 'btn btn-outline-primary btn-sm');
            edit.type = 'button';
            edit.addEventListener('click', openEditor);
            const profile = node('a', copy.employee_profile, 'btn btn-outline-secondary btn-sm');
            profile.href = `/panel/employees/${person.id}`;
            actions.append(edit, profile);
            body.append(actions, node('p', copy.scope_hint, 'tm-note'));
            detail.replaceChildren(body);
            detail.scrollTop = 0;
        };
        const filter = () => {
            const term = search.value.trim().toLocaleLowerCase();
            let firstVisible = null;
            rows.forEach(row => {
                const person = people.get(Number(row.dataset.person));
                const searchable = [person.name, ...person.positions, ...person.workstations.map(station => station.name),
                    ...person.product_ids.map(id => products.get(id)?.name || '')].join(' ').toLocaleLowerCase();
                row.hidden = !searchable.includes(term);
                if (!row.hidden && firstVisible === null) firstVisible = person.id;
            });
            root.querySelectorAll('[data-sector-column]').forEach(cell => {
                cell.hidden = sectorFilter.value !== '' && cell.dataset.sectorColumn !== sectorFilter.value;
            });
            document.getElementById('tm-no-results').hidden = firstVisible !== null || rows.length === 0;
            if (editSelected) editSelected.disabled = firstVisible === null;
            if (!rows.some(row => !row.hidden && Number(row.dataset.person) === selected)) {
                if (firstVisible !== null) showPerson(firstVisible);
                else detail.replaceChildren(node('div', copy.no_results, 'fb-card-body'));
            } else if (firstVisible !== null && !detail.querySelector('.tm-detail-head')) {
                showPerson(selected);
            }
        };
        search.addEventListener('input', filter);
        sectorFilter.addEventListener('change', filter);
        rows.forEach(row => row.addEventListener('click', () => showPerson(Number(row.dataset.person))));

        const modalElement = document.getElementById('tm-assignment-modal');
        const modal = new bootstrap.Modal(modalElement);
        const form = document.getElementById('tm-assignment-form');
        const options = document.getElementById('tm-assignment-options');
        const save = document.getElementById('tm-save');
        const error = document.getElementById('tm-assignment-error');
        let editing = null, expected = [], busy = false;
        function openEditor() {
            const person = people.get(selected);
            if (!person) return;
            editing = person.id;
            expected = person.workstations.map(station => station.id);
            document.getElementById('tm-assignment-person').textContent = person.name;
            error.textContent = '';
            const stations = new Map(map.workstations.map(station => [station.id, station]));
            person.workstations.forEach(station => { if (!stations.has(station.id)) stations.set(station.id, station); });
            options.replaceChildren();
            stations.forEach(station => {
                const label = node('label', undefined, 'tm-option');
                const checkbox = node('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'workstation_ids';
                checkbox.value = String(station.id);
                checkbox.className = 'form-check-input';
                checkbox.checked = expected.includes(station.id);
                const text = node('span', station.name);
                text.append(node('small', sectors.get(station.sector_id)?.name || (station.sector_id ? copy.no_catalog_products : copy.no_sector)));
                label.append(checkbox, text);
                options.append(label);
            });
            if (!stations.size) options.append(node('p', copy.no_station_catalog, 'tm-note'));
            modal.show();
        }
        modalElement.addEventListener('hide.bs.modal', event => { if (busy) event.preventDefault(); });
        editSelected?.addEventListener('click', openEditor);
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy || editing === null) return;
            busy = save.disabled = true;
            const checkboxes = [...options.querySelectorAll('input')];
            const ids = checkboxes.filter(input => input.checked).map(input => Number(input.value));
            checkboxes.forEach(input => { input.disabled = true; });
            error.textContent = '';
            save.textContent = copy.saving;
            try {
                const response = await window.api(`/ajax/team/employees/${editing}/workstations`, {
                    method: 'PUT', data: {csrf, workstation_ids: ids, expected_workstation_ids: expected}
                });
                if (response.ok !== true || response.success === false) {
                    const reason = response.reason;
                    throw new Error(reason === 'assignment_conflict' ? copy.conflict : reason === 'csrf' ? copy.session_expired : copy.save_failed);
                }
                window.location.reload();
            } catch (failure) {
                error.textContent = failure.message && [copy.conflict, copy.session_expired, copy.save_failed].includes(failure.message) ? failure.message : copy.save_failed;
            } finally {
                busy = save.disabled = false;
                save.textContent = copy.save;
                checkboxes.forEach(input => { input.disabled = false; });
            }
        });
        if (selected !== undefined) showPerson(selected);
        filter();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
