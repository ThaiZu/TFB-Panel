(() => {
    'use strict';
    const root = document.querySelector('[data-webshop-payments]');
    if (!root || root.dataset.initialized) return;
    root.dataset.initialized = '1';
    const t = JSON.parse(root.querySelector('[data-messages]').textContent);
    const q = selector => root.querySelector(selector);
    let state = null, busy = false;
    let sellerIdentity = null;
    let recoveryReference = null;
    const notice = (key, type = 'info') => {
        q('[data-notice]').textContent = t['wp_' + key] || t.wp_failed;
        q('[data-notice]').className = 'alert alert-' + type;
    };
    function onboardingProgress(active) {
        q('[data-onboarding-progress]').hidden = !active;
        q('[data-onboard]').setAttribute('aria-busy', String(active));
    }
    function controls() {
        q('[data-onboard]').disabled = busy || !state?.can_onboard;
        q('[data-refresh]').disabled = busy || !state?.can_refresh;
        q('[data-retry]').disabled = busy;
        q('[data-confirm]').disabled = busy;
        q('[data-check-status]').disabled = busy;
        q('[data-copy-support]').disabled = busy;
        q('[data-retry-confirm]').disabled = busy;
    }
    function recovery(data, reason = '') {
        let kind = data?.recovery?.kind;
        reason = reason || data?.disabled_reason || data?.recovery?.reason || '';
        if (reason === 'stripe_creation_reconciliation_required') kind = 'reconcile';
        else if (['migration_required', 'stripe_not_configured', 'stripe_return_url_invalid'].includes(reason)) kind = 'setup';
        if (!kind || kind === 'none') {
            if (reason === 'stripe_creation_reconciliation_required') kind = 'reconcile';
            else if (['migration_required', 'stripe_not_configured', 'stripe_return_url_invalid', 'stripe_platform_setup_required'].includes(reason)) kind = 'setup';
            else if (reason === 'seller_data_missing') kind = 'seller';
            else if (data?.account_id && (reason || ['pending', 'restricted'].includes(data.status))) kind = 'account';
        }
        if (!['setup', 'rejected', 'unknown', 'reconcile', 'account', 'seller'].includes(kind)) {
            q('[data-recovery]').hidden = true; return;
        }
        q('[data-recovery]').hidden = false;
        q('[data-recovery-explanation]').textContent = t['wp_recovery_' + kind];
        q('[data-recovery-next]').textContent = t['wp_recovery_' + kind + '_next'];
        // Copy only a deliberately limited support summary, never the full API response or account links.
        const safe = value => typeof value === 'string' && /^[a-zA-Z0-9_.:-]{1,160}$/.test(value) ? value : '-';
        q('[data-support-details]').value = [
            'Shop: ' + (Number.isSafeInteger(data?.shop_id) ? data.shop_id : '-'),
            'Environment: ' + safe(data?.environment),
            'Reference: ' + safe(data?.recovery?.reference),
            'State: ' + safe(kind),
            'Reason: ' + safe(reason),
        ].join('\n');
        q('[data-copy-result]').textContent = '';
    }
    async function request(action, payload = {}) {
        const response = await fetch(root.dataset.endpoint + '/' + action, {
            method: action === 'status' ? 'GET' : 'POST', credentials: 'same-origin', cache: 'no-store',
            headers: {Accept: 'application/json', ...(action === 'status' ? {} : {'Content-Type': 'application/json'})},
            ...(action === 'status' ? {} : {body: JSON.stringify({...payload, _csrf: root.dataset.csrf})}),
        });
        let data;
        try { data = await response.json(); } catch (_) { throw new Error('failed'); }
        if (!response.ok || !data.success || !data.data) throw new Error(data.reason || 'failed');
        return data.data;
    }
    function render(data) {
        state = data;
        q('[data-checkout-scope]').textContent = data.checkout_enabled ? t.wp_checkout_enabled : t.wp_scope;
        q('[data-confirm-error]').hidden = true;
        q('[data-retry-confirm-error]').hidden = true;
        const reference = data.recovery?.reference || null;
        if (reference !== recoveryReference) q('[data-retry-confirm]').checked = false;
        recoveryReference = reference;
        q('[data-account]').hidden = false;
        q('[data-retry]').hidden = true;
        const seller = data.seller || {};
        const identity = JSON.stringify(seller);
        if (sellerIdentity !== null && sellerIdentity !== identity) q('[data-confirm]').checked = false;
        sellerIdentity = identity;
        q('[data-value=seller]').textContent = [seller.name, seller.tax_number, seller.country, seller.email].filter(Boolean).join(' · ') || t.wp_unknown;
        q('[data-value=environment]').textContent = t['wp_environment_' + data.environment] || t.wp_unknown;
        q('[data-value=status]').textContent = t['wp_status_' + data.status] || t.wp_status_unavailable;
        for (const field of ['charges_enabled', 'payouts_enabled']) q('[data-value=' + field + ']').textContent = data[field] ? t.wp_yes : t.wp_no;
        q('[data-requirements]').hidden = !(data.requirements || []).length;
        q('[data-seller-confirm]').hidden = !data.can_onboard;
        q('[data-onboard]').textContent = data.account_id ? t.wp_continue : data.recovery?.kind === 'rejected' ? t.wp_retry_connect : t.wp_connect;
        q('[data-retry-confirm-wrap]').hidden = !(data.can_onboard && data.recovery?.kind === 'rejected');
        if (data.disabled_reason) notice(data.disabled_reason, 'warning');
        else if (data.recovery?.reason) notice(data.recovery.reason, 'warning');
        else notice(data.status === 'ready' ? (data.checkout_enabled ? 'checkout_enabled' : 'connected') : 'onboarding_help');
        recovery(data);
        controls();
    }
    async function load(action = 'status') {
        if (busy) return;
        busy = true; controls(); notice('loading'); q('[data-recovery]').hidden = true;
        try { render(await request(action)); }
        catch (error) {
            // Never offer account creation from a stale status after a failed status check.
            state = null; notice(error.message, 'danger'); q('[data-retry]').hidden = false;
        } finally { busy = false; controls(); }
    }
    q('[data-confirm]').addEventListener('change', () => {q('[data-confirm-error]').hidden = q('[data-confirm]').checked;});
    q('[data-retry]').addEventListener('click', () => load());
    q('[data-check-status]').addEventListener('click', () => load(state?.can_refresh ? 'refresh' : 'status'));
    q('[data-retry-confirm]').addEventListener('change', () => {q('[data-retry-confirm-error]').hidden = q('[data-retry-confirm]').checked;});
    q('[data-copy-support]').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(q('[data-support-details]').value);
            q('[data-copy-result]').textContent = t.wp_copied;
        } catch (_) {
            q('[data-support-details]').focus(); q('[data-support-details]').select();
            q('[data-copy-result]').textContent = t.wp_copy_manual;
        }
    });
    q('[data-refresh]').addEventListener('click', () => load('refresh'));
    q('[data-onboard]').addEventListener('click', async () => {
        if (busy || !state?.can_onboard) return;
        if (!q('[data-confirm]').checked) {q('[data-confirm-error]').hidden = false; q('[data-confirm]').focus(); return;}
        if (state.recovery?.kind === 'rejected' && !q('[data-retry-confirm]').checked) {
            q('[data-retry-confirm-error]').hidden = false; q('[data-retry-confirm]').focus(); return;
        }
        busy = true; controls(); notice('redirecting');
        onboardingProgress(true);
        q('[data-recovery]').hidden = true;
        try {
            const data = await request('onboarding', {confirm_seller: true, retry_confirmed: q('[data-retry-confirm]').checked});
            const url = new URL(data.url);
            if (url.protocol !== 'https:' || !['connect.stripe.com', 'accounts.stripe.com'].includes(url.hostname) || url.username || url.password || (url.port && url.port !== '443')) throw new Error('failed');
            window.location.assign(url.href);
        } catch (error) {
            onboardingProgress(false);
            const previous = state;
            state = null;
            q('[data-retry-confirm]').checked = false;
            // Refresh persisted outcome before allowing another creation attempt.
            try { render(await request('status')); }
            catch (_) { q('[data-retry]').hidden = false; }
            // A hard failure must override a stale or incomplete status response as well.
            if (['stripe_creation_reconciliation_required', 'stripe_return_url_invalid', 'stripe_not_configured', 'migration_required'].includes(error.message) && state) {
                state = {...state, can_onboard: false};
            }
            const outcome = state || {...previous, recovery: {...previous?.recovery, kind: 'unknown'}};
            notice(error.message, 'danger'); recovery(outcome, error.message);
            busy = false; controls();
        }
    });
    (async () => {
        await load();
        const returned = new URLSearchParams(location.search).get('stripe');
        if (returned === 'return' && state?.can_refresh) await load('refresh');
        else if (returned === 'refresh' && state?.can_onboard) notice('expired', 'warning');
    })();
})();
