(() => {
    'use strict';

    const app = document.querySelector('[data-office-members]');
    if (!app) return;
    const t = JSON.parse(document.getElementById('office-members-translations').textContent);
    const root = app.dataset.root;
    const officeId = Number(app.dataset.office);
    const dialog = document.querySelector('[data-members-dialog]');
    const q = (selector, parent = document) => parent.querySelector(selector);
    const esc = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    const text = key => t[key] || key;
    let members = [];
    let selected = null;
    let timer = null;
    let searchRevision = 0;
    let inviteBusy = false;

    function updateInviteActions() {
        dialog.querySelectorAll('[data-member-email-send]').forEach(button => { button.disabled = inviteBusy || !validEmail(); });
        q('[data-member-generate]', dialog).disabled = inviteBusy;
    }

    async function request(path = '', method = 'GET', data = null) {
        const options = {method, credentials: 'same-origin', headers: {Accept: 'application/json'}};
        if (data !== null) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify({...data, _csrf: app.dataset.csrf});
        }
        const response = await fetch(`${root}/ajax/offices/${officeId}${path}`, options);
        let json;
        try { json = await response.json(); } catch (_) { throw new Error(text('failed')); }
        if (!response.ok || json.success !== true) throw new Error(text(json.reason || 'failed'));
        return json.data || {};
    }

    function feedback(message = '', error = false, target = q('[data-members-feedback]')) {
        target.textContent = message;
        target.dataset.error = String(error);
    }

    function memberName(member) {
        return [member.name, member.surname].filter(Boolean).join(' ') || member.company_name || member.email;
    }

    function memberContact(member) {
        return [member.email, member.phone].filter(Boolean).join(' · ');
    }

    function render() {
        const list = q('[data-members-list]');
        list.setAttribute('aria-busy', 'false');
        if (!members.length) {
            list.innerHTML = `<p class="om-empty">${esc(text('members_empty'))}</p>`;
            return;
        }
        list.innerHTML = members.map(member => `<article class="om-member"><div class="om-avatar" aria-hidden="true">${esc(memberName(member).slice(0, 1).toUpperCase())}</div><div><strong>${esc(memberName(member))}</strong><small>${esc(memberContact(member))}</small></div><button class="btn btn-outline-danger" type="button" data-member-remove="${Number(member.client_id || member.id)}">${esc(text('remove'))}</button></article>`).join('');
    }

    async function load() {
        feedback(text('members_loading'));
        try {
            const detail = await request();
            q('[data-office-name]').textContent = detail.office?.name || text('members_page_title');
            members = Array.isArray(detail.members) ? detail.members : [];
            render();
            feedback('');
        } catch (error) {
            q('[data-members-list]').setAttribute('aria-busy', 'false');
            feedback(error.message, true);
        }
    }

    function resetDialog() {
        clearTimeout(timer);
        selected = null;
        q('[data-member-email-send]', dialog).disabled = true;
        q('[data-member-email]', dialog).value = '';
        q('[data-member-results]', dialog).innerHTML = `<p class="om-hint">${esc(text('members_search_min'))}</p>`;
        q('[data-member-confirm]', dialog).disabled = true;
        q('[data-member-generate]', dialog).disabled = false;
        q('[data-member-invite]', dialog).hidden = true;
        q('[data-members-modal-feedback]', dialog).textContent = '';
        updateInviteActions();
    }

    function openDialog() {
        resetDialog();
        dialog.showModal();
        q('[data-member-email]', dialog).focus();
    }

    function closeDialog() {
        clearTimeout(timer);
        searchRevision++;
        if (dialog.open) dialog.close();
    }

    function validEmail() {
        const input = q('[data-member-email]', dialog);
        return input.validity.valid && input.value.trim() !== '';
    }

    function renderMatches(clients) {
        const results = q('[data-member-results]', dialog);
        if (!clients.length) {
            results.innerHTML = `<section class="om-invite"><p class="om-hint">${esc(text('members_no_match'))}</p><div class="om-actions"><button type="button" class="btn btn-primary" data-member-email-send>${esc(text('members_invite_email'))}</button></div></section>`;
            updateInviteActions();
            return;
        }
        results.innerHTML = `<p class="om-result-label">${esc(text('members_search_results'))}</p>` + clients.map(client => {
            const alreadyAdded = members.some(member => Number(member.client_id || member.id) === Number(client.id));
            return `<button class="om-result" type="button" data-member-select="${Number(client.id)}" data-member-email="${esc(client.email || '')}" ${alreadyAdded ? 'disabled' : ''}><span><strong>${esc(memberName(client))}</strong><small>${esc(memberContact(client))}</small></span><em>${esc(alreadyAdded ? text('members_selected') : text('members_select'))}</em></button>`;
        }).join('');
    }

    async function search() {
        const revision = ++searchRevision;
        const input = q('[data-member-email]', dialog);
        const query = input.value.trim();
        selected = null;
        q('[data-member-confirm]', dialog).disabled = true;
        q('[data-member-generate]', dialog).disabled = false;
        q('[data-member-invite]', dialog).hidden = true;
        if (query.length < 2) {
            q('[data-member-results]', dialog).innerHTML = `<p class="om-hint">${esc(text('members_search_min'))}</p>`;
            return;
        }
        q('[data-member-results]', dialog).innerHTML = `<p class="om-hint">${esc(text('members_searching'))}</p>`;
        try {
            const result = await request(`/members/search?query=${encodeURIComponent(query)}`);
            if (revision !== searchRevision || input.value.trim() !== query || !dialog.open) return;
            renderMatches(Array.isArray(result.clients) ? result.clients : []);
        } catch (error) {
            if (revision !== searchRevision || input.value.trim() !== query || !dialog.open) return;
            q('[data-member-results]', dialog).innerHTML = `<p class="om-hint om-error">${esc(error.message || text('members_search_failed'))}</p>`;
        }
    }

    async function addSelected() {
        if (!selected) return;
        try {
            const result = await request('/members', 'POST', {client_id: Number(selected.id)});
            members = Array.isArray(result.members) ? result.members : members;
            render();
            closeDialog();
            feedback(text('members_added'));
            window.showSnack?.(true, text('members_added'));
        } catch (error) {
            q('[data-members-modal-feedback]', dialog).textContent = error.message;
        }
    }

    async function generateInvite(sendEmail = false) {
        if (inviteBusy) return;
        const email = q('[data-member-email]', dialog).value.trim();
        if (sendEmail && !validEmail()) {
            q('[data-members-modal-feedback]', dialog).textContent = text('members_email_invalid');
            return;
        }
        inviteBusy = true;
        updateInviteActions();
        try {
            const result = sendEmail
                ? await request('/members/invite', 'POST', {email, locale: document.documentElement.lang || 'en'})
                : await request('/invite');
            if (!sendEmail && !result.invite) result.invite = (await request('/invite', 'POST')).invite;
            const url = result.invite?.url || '';
            q('[data-member-invite-url]', dialog).value = url;
            q('[data-member-invite]', dialog).hidden = !url;
            q('[data-members-modal-feedback]', dialog).textContent = sendEmail ? text('members_invite_queued') : text('members_invite_generated');
        } catch (error) {
            q('[data-members-modal-feedback]', dialog).textContent = error.message;
        } finally { inviteBusy = false; updateInviteActions(); }
    }

    async function copyInvite() {
        const input = q('[data-member-invite-url]', dialog);
        try {
            if (navigator.clipboard?.writeText) await navigator.clipboard.writeText(input.value);
            else { input.focus(); input.select(); document.execCommand('copy'); }
            q('[data-members-modal-feedback]', dialog).textContent = text('members_invite_copied');
        } catch (_) { q('[data-members-modal-feedback]', dialog).textContent = text('failed'); }
    }

    app.addEventListener('click', async event => {
        const add = event.target.closest('[data-member-add]');
        if (add) return openDialog();
        const remove = event.target.closest('[data-member-remove]');
        if (!remove || !confirm(text('members_remove_confirm'))) return;
        try {
            const result = await request(`/members/${Number(remove.dataset.memberRemove)}`, 'DELETE');
            members = Array.isArray(result.members) ? result.members : members.filter(member => Number(member.client_id || member.id) !== Number(remove.dataset.memberRemove));
            render(); feedback(text('members_removed')); window.showSnack?.(true, text('members_removed'));
        } catch (error) { feedback(error.message, true); }
    });
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-members-close]')) return closeDialog();
        const choice = event.target.closest('[data-member-select]');
        if (choice) {
            clearTimeout(timer);
            searchRevision++;
            const id = Number(choice.dataset.memberSelect);
            const candidate = [...dialog.querySelectorAll('[data-member-select]')].find(button => Number(button.dataset.memberSelect) === id);
            selected = {id, name: candidate.querySelector('strong').textContent, email: choice.dataset.memberEmail || ''};
            q('[data-member-email]', dialog).value = selected.email;
            updateInviteActions();
            q('[data-member-confirm]', dialog).disabled = false;
            q('[data-member-generate]', dialog).disabled = false;
            q('[data-member-results]', dialog).querySelectorAll('.om-result').forEach(button => button.classList.toggle('is-selected', Number(button.dataset.memberSelect) === id));
        }
        if (event.target.closest('[data-member-confirm]')) addSelected();
        if (event.target.closest('[data-member-generate]')) generateInvite(false);
        if (event.target.closest('[data-member-email-send]')) generateInvite(true);
        if (event.target.closest('[data-member-copy]')) copyInvite();
    });
    q('[data-member-email]', dialog).addEventListener('input', () => {
        clearTimeout(timer);
        searchRevision++;
        selected = null;
        q('[data-member-confirm]', dialog).disabled = true;
        updateInviteActions();
        timer = setTimeout(search, 500);
    });
    dialog.addEventListener('cancel', event => { event.preventDefault(); closeDialog(); });
    load();
})();
