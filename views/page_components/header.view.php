<?php
$themeConfigPath = THEME_CONFIG_PATH . "/panel-theme-config.json";
$langCode = GlobalRegistry::get('lang_code') ?? 'en';

if (file_exists($themeConfigPath)) {
    $themeConfig = json_decode(file_get_contents($themeConfigPath), true);
}
$backgroundColor = $themeConfig["background_color"] ?? "#ffffff";
?>

<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langCode, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <script>window.panelLocale = document.documentElement.lang === "en" ? "en-GB" : document.documentElement.lang;</script>
    <?= $shopContextHead ?? '' ?>
    <?php require __DIR__ . '/browser_telemetry.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($pageTitle) ? $pageTitle : ($translations['default_title'] ?? 'Default Title')?></title>
    <link rel="icon" href="<?=SHARED_FILES_URL?>/tfb-images/favicon.ico" sizes="any"> <!-- fallback -->

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/bootstrap.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/perfect-scrollbar/perfect-scrollbar.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/app.css">
    <link rel="shortcut icon" href="<?=ROOT?>/assets/images/favicon.svg" type="image/x-icon">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/snackbarStyle.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/custom.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/dripicons/webfont.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/pages/dripicons.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/vendors/choices.js/choices.min.css" />

    <link rel="stylesheet" href="<?=ROOT?>/assets/css/filepond.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/filepond-plugin-image-preview.css">
    <link rel="stylesheet" href="<?=ROOT?>/assets/css/application-email.css">

    <?php require __DIR__ . '/pwa_head_meta.php'; ?>

    <style>
        :root {
            --background-color: <?= $backgroundColor ?>;
        }

        body{
            background-color: var(--background-color) !important;
        }

        .badge-notification {
            position: absolute;
            right: 20px;
            padding: 3px;
        }

        #notification-banner-container {
            display: grid;
            gap: .75rem;
            margin: 0 2rem 1rem;
        }

        .navbar-notification {
            --notification-accent: #0d6efd;
            --notification-surface: #eef5ff;
            --notification-text: #173b6d;
            position: relative;
            display: grid;
            grid-template-columns: 2.25rem minmax(0, 1fr);
            column-gap: .75rem;
            align-items: start;
            margin: 0;
            padding: 1rem 3.25rem 1rem 1rem;
            border: 1px solid color-mix(in srgb, var(--notification-accent) 28%, white);
            border-left: 4px solid var(--notification-accent);
            border-radius: .75rem;
            background: var(--notification-surface);
            color: var(--notification-text);
            box-shadow: 0 .5rem 1.25rem rgba(31, 53, 92, .08);
        }

        .navbar-notification::before { content: "!"; display: grid; width: 2.25rem; height: 2.25rem; place-items: center; border-radius: 50%; background: color-mix(in srgb, var(--notification-accent) 14%, white); color: var(--notification-accent); font-weight: 800; font-size: 1.05rem; }
        .navbar-notification.alert-warning { --notification-accent: #b77900; --notification-surface: #fff8e6; --notification-text: #6a4700; }
        .navbar-notification.alert-urgent, .navbar-notification.alert-danger { --notification-accent: #c93645; --notification-surface: #fff1f2; --notification-text: #7f1d2a; }
        .navbar-notification.alert-success { --notification-accent: #23804d; --notification-surface: #edf9f1; --notification-text: #155a35; }
        .navbar-notification strong, .navbar-notification > div { grid-column: 2; min-width: 0; }
        .navbar-notification strong { margin-bottom: .15rem; font-size: .95rem; line-height: 1.35; }
        .navbar-notification > div { font-size: .875rem; line-height: 1.45; }
        .navbar-notification .notification-action-btn { grid-column: 2; justify-self: start; background: var(--notification-accent); color: #fff; }
        .navbar-notification .notification-action-btn:hover { background: var(--notification-text); color: #fff; }
        .navbar-notification .btn-close { position: absolute; top: .75rem; right: .75rem; width: 2rem; height: 2rem; padding: .5rem; border-radius: .375rem; opacity: .55; }
        .navbar-notification .btn-close:hover, .navbar-notification .btn-close:focus-visible { background-color: rgba(0, 0, 0, .06); opacity: .9; }
        @media (max-width: 1199px) { #notification-banner-container { margin-inline: 1rem; } }
        @media (max-width: 575px) { #notification-banner-container { margin-inline: .75rem; } .navbar-notification { grid-template-columns: 1.9rem minmax(0, 1fr); padding: .875rem 3rem .875rem .875rem; } .navbar-notification::before { width: 1.9rem; height: 1.9rem; } }

        header .dropdown-menu {
            position: absolute;
            z-index: 2000;
        }

        .notification-item a {
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            transition: background 0.15s;
        }

        .notification-item a:hover {
            background: rgba(0, 0, 0, 0.05);
            border-radius: 4px;
        }

        .notification-item.has-link {
            cursor: pointer;
        }

        .notification-action-btn {
            display: inline-block;
            margin-top: 6px;
            padding: 3px 12px;
            border-radius: 4px;
            font-size: 0.82em;
            font-weight: 600;
            text-decoration: none;
            background: rgba(0,0,0,0.08);
            color: inherit;
            transition: background 0.15s;
        }

        .notification-action-btn:hover {
            background: rgba(0,0,0,0.18);
            color: inherit;
            text-decoration: none;
        }

        .navbar-status-stack {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .navbar-status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            min-height: 28px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
        }

        .navbar-status-pill:hover {
            text-decoration: none;
            opacity: 0.92;
        }

        .navbar-status-ok {
            background: #e7f6ec;
            color: #1c6b37;
        }

        .navbar-status-warning {
            background: #fff3cd;
            color: #7a5b00;
        }

        .navbar-status-danger {
            background: #fde2e2;
            color: #9f1d2d;
        }

        .navbar-status-muted {
            background: #eef1f4;
            color: #5c6670;
        }

        /* The shortcuts and the status go to the next line instead of widening the page. */
        @media (max-width: 1799px) {
            .navbar .container-fluid, .navbar .navbar-collapse, .navbar .navbar-center, .navbar .navbar-nav, .navbar .quick-tags { flex-wrap: wrap; row-gap: 8px; }
            .navbar .navbar-collapse, .navbar .navbar-center { min-width: 0; }
            #main .navbar { height: auto; }
        }
    </style>
    
    <!-- DISABLE ENTER ON EVERY PAGE -->
    <script>
        window.addEventListener('keydown',function(e) {
            if (e.keyIdentifier=='U+000A' || e.keyIdentifier=='Enter' || e.keyCode==13) {
                if (e.target.nodeName=='INPUT' && e.target.type=='text') {
                    e.preventDefault();

                    return false;
                }
            }
        }, true);

        // Klucze cache są izolowane per sklep/użytkownik, aby uniknąć
        // wyświetlania powiadomień innego sklepu po zmianie konta.
        const _NOTIF_SHOP_ID = <?= json_encode((string)(GlobalRegistry::get('user') ? GlobalRegistry::get('user')->getIdShop() : 'guest')) ?>;
        const NOTIF_CACHE_KEY = 'notifications_cache_' + _NOTIF_SHOP_ID;
        const NOTIF_CACHE_TTL = 60 * 1000; // 60 sekund
        const NOTIF_READ_KEY = 'notifications_read_' + _NOTIF_SHOP_ID;
        const NOTIF_TEXTS = {
            empty: <?= json_encode($translations['no_notifications'] ?? 'Brak nowych powiadomień') ?>,
            goTo: <?= json_encode($translations['go_to'] ?? 'Przejdź') ?>,
            close: <?= json_encode($translations['close'] ?? 'Close') ?>,
            fetchError: <?= json_encode($translations['notifications_fetch_error'] ?? 'Błąd pobierania powiadomień:') ?>,
            markReadError: <?= json_encode($translations['notifications_mark_read_error'] ?? 'Nie udało się oznaczyć powiadomienia jako przeczytane na serwerze:') ?>
        };

        // Usuń klucze powiadomień innych sklepów i stare klucze bez sufiksu
        // przy każdym załadowaniu strony (np. po zalogowaniu innego użytkownika).
        (function purgeStaleNotificationCache() {
            const toRemove = [];
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (!key) continue;
                const isNotifKey = key === 'notifications_cache' || key === 'notifications_read'
                    || key.startsWith('notifications_cache_') || key.startsWith('notifications_read_');
                if (isNotifKey && key !== NOTIF_CACHE_KEY && key !== NOTIF_READ_KEY) {
                    toRemove.push(key);
                }
            }
            toRemove.forEach(k => localStorage.removeItem(k));
        })();

        function getReadNotifications() {
            try {
                return JSON.parse(localStorage.getItem(NOTIF_READ_KEY)) || [];
            } catch {
                return [];
            }
        }

        function markNotificationAsRead(id) {
            const read = new Set(getReadNotifications());
            read.add(id);
            localStorage.setItem(NOTIF_READ_KEY, JSON.stringify([...read]));
        }

        function isNotificationRead(id) {
            const read = getReadNotifications();
            return read.includes(id);
        }

        async function fetchNotifications(force = false) {
            try {
                if (!force) {
                    const raw = localStorage.getItem(NOTIF_CACHE_KEY);
                    if (raw) {
                        const cached = JSON.parse(raw);
                        if (Date.now() - cached.ts < NOTIF_CACHE_TTL) {
                            return cached.data;
                        }
                    }
                }

                const response = await api(`/ajax/notifications`, { method: "GET" });


                if (!response.ok) throw new Error('HTTP ' + response.status);

                const data = response.data || [];
                localStorage.setItem(NOTIF_CACHE_KEY, JSON.stringify({
                    ts: Date.now(),
                    data
                }));

                return data;
            } catch (e) {
                console.error(NOTIF_TEXTS.fetchError, e);
                // fallback na cache jeśli jest
                const raw = localStorage.getItem(NOTIF_CACHE_KEY);
                if (raw) {
                    try {
                        return JSON.parse(raw).data || [];
                    } catch (_) {
                    }
                }
                return [];
            }
        }

        function renderNotifications(notifs) {
            // 🔸 Usuń już przeczytane powiadomienia
            const read = getReadNotifications();
            const unread = notifs.filter(n => !read.includes(n.id));

            // 🔸 Aktualizuj badge w dzwonku
            const badge = document.querySelector('.badge-notification');
            if (badge) {
                if (unread.length > 0) {
                    badge.textContent = notifs.length;
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }

            // 🔸 Wyczyść dropdown (zostaw nagłówek)
            const dropdown = document.querySelector('.dropdown-menu.dropdown-menu-end');
            if (dropdown) {
                const header = dropdown.querySelector('.dropdown-header');
                dropdown.innerHTML = '';
                if (header) dropdown.appendChild(header);

                if (unread.length === 0) {
                    const empty = document.createElement('li');
                    empty.className = 'dropdown-item text-muted text-center small py-2';
                    empty.textContent = NOTIF_TEXTS.empty;
                    dropdown.appendChild(empty);
                }

                unread.forEach(n => {
                    const li = document.createElement('li');
                    li.className = 'dropdown-item notification-item' + (n.action_url ? ' has-link' : '');

                    const actionUrl = n.action_url ? `${n.action_url}` : null;

                    const a = document.createElement('a');
                    a.className = 'd-flex align-items-center';
                    a.href = actionUrl || '#';
                    if (actionUrl) {
                        a.dataset.notifId = n.id;
                        a.dataset.actionUrl = actionUrl;
                        a.addEventListener('click', function (e) {
                            handleNotificationClick(n.id, actionUrl, e);
                        });
                    }

                    const inner = document.createElement('div');
                    inner.className = 'notification-text ms-4';
                    inner.innerHTML = `
                        <p class="notification-title font-bold">${escapeHtml(n.title)}</p>
                        <p class="notification-subtitle font-thin text-sm">${n.message}</p>
                        ${actionUrl && n.action_label ? `<span class="notification-action-btn">${escapeHtml(n.action_label)}</span>` : ''}
                    `;

                    a.appendChild(inner);
                    li.appendChild(a);
                    dropdown.appendChild(li);
                });
            }

            // 🔸 Wyczyść i zaktualizuj banner powyżej navbaru
            const bannerContainer = document.getElementById('notification-banner-container');
            if (bannerContainer) {
                bannerContainer.innerHTML = '';
                unread.forEach(n => {
                    const actionUrl = n.action_url ? `${n.action_url}` : null;
                    const div = document.createElement('div');
                    div.className = `alert navbar-notification alert-${n.priority || 'info'} alert-dismissible fade show`;
                    div.dataset.id = n.id;
                    div.setAttribute('role', 'alert');

                    const strong = document.createElement('strong');
                    strong.textContent = n.title;
                    div.appendChild(strong);

                    const msgDiv = document.createElement('div');
                    msgDiv.innerHTML = n.message || '';
                    div.appendChild(msgDiv);

                    if (actionUrl) {
                        const actionBtn = document.createElement('a');
                        actionBtn.href = actionUrl;
                        actionBtn.className = 'notification-action-btn mt-1';
                        actionBtn.textContent = n.action_label || NOTIF_TEXTS.goTo;
                        actionBtn.addEventListener('click', function (e) {
                            handleNotificationClick(n.id, actionUrl, e);
                        });
                        div.appendChild(actionBtn);
                    }

                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'btn-close';
                    closeBtn.setAttribute('data-bs-dismiss', 'alert');
                    closeBtn.setAttribute('aria-label', NOTIF_TEXTS.close);
                    closeBtn.addEventListener('click', function (e) {
                        handleNotificationClick(n.id, null, e);
                    });
                    div.appendChild(closeBtn);

                    bannerContainer.appendChild(div);
                });
            }
        }

        // Pomocnicza funkcja do uniknięcia XSS
        function escapeHtml(unsafe) {
            if (!unsafe) return '';
            return unsafe
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function handleNotificationClick(id, actionUrl, event) {
            markNotificationAsRead(id);
            markNotificationAsReadServer(id);

            if (actionUrl) {
                if (!event || (event.target && event.target.closest('.btn-close'))) {
                    fetchNotifications(true).then(renderNotifications);
                }
                // Nawigacja odbywa się przez href na elemencie <a> - nie blokujemy domyślnej akcji
            } else {
                // Brak linku - tylko odśwież widok
                fetchNotifications(true).then(renderNotifications);
            }
        }

        async function markNotificationAsReadServer(id) {
            try {
                await api(`/ajax/notifications/${id}/read`, { method: "POST" });
            } catch (e) {
                console.warn(NOTIF_TEXTS.markReadError, e);
            }
        }

        /**
         * Usuwa wszystkie klucze powiadomień z localStorage (wszystkich sklepów).
         * Wywoływane przed wylogowaniem, aby kolejny zalogowany użytkownik
         * nie widział powiadomień poprzedniej sesji.
         */
        function clearNotificationsCache() {
            const keysToRemove = [];
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i);
                if (key && (key.startsWith('notifications_cache_') || key.startsWith('notifications_read_'))) {
                    keysToRemove.push(key);
                }
            }
            keysToRemove.forEach(key => localStorage.removeItem(key));
        }


        setInterval(async () => {
            const notifications = await fetchNotifications();
            renderNotifications(notifications);
        }, 60000); // co 60 sekund

        function formatDateFromUnix(ts) {
            if (!ts) return null;
            return new Date(ts * 1000).toLocaleDateString(dateLocale);
        }

        function formatIsoDate(dateString) {
            if (!dateString) return null;
            return new Date(dateString + 'T00:00:00').toLocaleDateString(dateLocale);
        }

        function applyNavbarStatus(elementId, text, className) {
            const el = document.getElementById(elementId);
            if (!el) return;
            el.textContent = text;
            el.classList.remove('navbar-status-ok', 'navbar-status-warning', 'navbar-status-danger', 'navbar-status-muted');
            el.classList.add(className);
        }

        const dateLocale = (() => {
            switch (<?= json_encode($langCode) ?>) {
                case 'pl':
                    return 'pl-PL';
                case 'fr':
                    return 'fr-FR';
                case 'it':
                    return 'it-IT';
                case 'nl':
                    return 'nl-NL';
                default:
                    return 'en-US';
            }
        })();

        const LICENSE_TEXTS = {
            activeUntil: <?= json_encode($translations['navbar_license_active_until'] ?? 'License: active until %s') ?>,
            active: <?= json_encode($translations['navbar_license_active'] ?? 'License: active') ?>,
            trialUntil: <?= json_encode($translations['navbar_license_trial_until'] ?? 'License: trial until %s') ?>,
            trial: <?= json_encode($translations['navbar_license_trial'] ?? 'License: trial') ?>,
            paymentFailed: <?= json_encode($translations['navbar_license_payment_failed'] ?? 'License: payment failed') ?>,
            requiresAction: <?= json_encode($translations['navbar_license_requires_action'] ?? 'License: action required') ?>,
            noData: <?= json_encode($translations['navbar_license_no_data'] ?? 'License: no data') ?>,
            manageSubscription: <?= json_encode($translations['license_banner_manage_subscription'] ?? 'Manage subscription') ?>,
            activateSubscription: <?= json_encode($translations['license_banner_activate_subscription'] ?? 'Activate subscription') ?>,
            updatePayment: <?= json_encode($translations['license_banner_update_payment'] ?? 'Update payment') ?>,
            renewSubscription: <?= json_encode($translations['license_banner_renew_subscription'] ?? 'Renew subscription') ?>,
            details: <?= json_encode($translations['license_banner_details'] ?? 'Details') ?>,
            trialMessage: <?= json_encode($translations['license_banner_trial_message'] ?? 'You are using a trial period%s. Activate your subscription to keep access.') ?>,
            paymentFailedMessage: <?= json_encode($translations['license_banner_payment_failed_message'] ?? 'Subscription payment failed. Update your payment details to avoid losing access.') ?>,
            expiredMessage: <?= json_encode($translations['license_banner_expired_message'] ?? 'Your subscription has expired. Renew it to regain full access.') ?>,
            blockedMessage: <?= json_encode($translations['license_banner_blocked_message'] ?? 'Access to the application has been blocked. Contact support or renew your subscription.') ?>,
            close: <?= json_encode($translations['close'] ?? 'Close') ?>
        };

        const ROYALTY_TEXTS = {
            overdueFrom: <?= json_encode($translations['navbar_royalties_overdue_from'] ?? 'Royalties: overdue since %s') ?>,
            overdue: <?= json_encode($translations['navbar_royalties_overdue'] ?? 'Royalties: overdue') ?>,
            duePending: <?= json_encode($translations['navbar_royalties_due_pending'] ?? 'Royalties: due pending') ?>,
            dueInDays: <?= json_encode($translations['navbar_royalties_due_in_days'] ?? 'Royalties: due in %s days') ?>,
            dueOn: <?= json_encode($translations['navbar_royalties_due_on'] ?? 'Royalties: due on %s') ?>,
            allPaid: <?= json_encode($translations['navbar_royalties_all_paid'] ?? 'Royalties: all paid') ?>,
            noData: <?= json_encode($translations['navbar_royalties_no_data'] ?? 'Royalties: no data') ?>
        };

        function formatTemplate(template, value) {
            return template.replace('%s', value);
        }

        function updateLicenseNavbar(status, validUntil, trialEnd) {
            const dateLabel = formatDateFromUnix(validUntil || trialEnd);

            if (status === 'active') {
                applyNavbarStatus('navbar-license-status', dateLabel ? formatTemplate(LICENSE_TEXTS.activeUntil, dateLabel) : LICENSE_TEXTS.active, 'navbar-status-ok');
                return;
            }

            if (status === 'trialing') {
                applyNavbarStatus('navbar-license-status', dateLabel ? formatTemplate(LICENSE_TEXTS.trialUntil, dateLabel) : LICENSE_TEXTS.trial, 'navbar-status-warning');
                return;
            }

            if (status === 'past_due') {
                applyNavbarStatus('navbar-license-status', LICENSE_TEXTS.paymentFailed, 'navbar-status-warning');
                return;
            }

            if (status === 'canceled' || status === 'expired' || status === 'blocked') {
                applyNavbarStatus('navbar-license-status', LICENSE_TEXTS.requiresAction, 'navbar-status-danger');
                return;
            }

            applyNavbarStatus('navbar-license-status', LICENSE_TEXTS.noData, 'navbar-status-muted');
        }

        function updateRoyaltyNavbar(data) {
            const state = data.payment_state || 'clear';

            if (state === 'overdue' || data.is_blocked) {
                const overdueDate = formatIsoDate(data.oldest_due_date);
                const overdueText = overdueDate
                    ? formatTemplate(ROYALTY_TEXTS.overdueFrom, overdueDate)
                    : ROYALTY_TEXTS.overdue;
                applyNavbarStatus('navbar-royalty-status', overdueText, 'navbar-status-danger');
                return;
            }

            if (state === 'upcoming') {
                const dueDate = formatIsoDate(data.upcoming_due_date);
                const days = data.days_until_due;
                let upcomingText = ROYALTY_TEXTS.duePending;
                if (typeof days === 'number' && days >= 0) {
                    upcomingText = formatTemplate(ROYALTY_TEXTS.dueInDays, days);
                } else if (dueDate) {
                    upcomingText = formatTemplate(ROYALTY_TEXTS.dueOn, dueDate);
                }
                applyNavbarStatus('navbar-royalty-status', upcomingText, 'navbar-status-warning');
                return;
            }

            applyNavbarStatus('navbar-royalty-status', ROYALTY_TEXTS.allPaid, 'navbar-status-ok');
        }

        function loadLicenseNavbarStatus() {
            return fetch(`<?=ROOT?>/ajax/billing/status`, { credentials: 'same-origin' })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (!data) {
                        applyNavbarStatus('navbar-license-status', LICENSE_TEXTS.noData, 'navbar-status-muted');
                        return;
                    }
                    updateLicenseNavbar(data.license_status, data.valid_until, data.trial_end);
                })
                .catch(() => {
                    applyNavbarStatus('navbar-license-status', LICENSE_TEXTS.noData, 'navbar-status-muted');
                });
        }

        function loadRoyaltyNavbarStatus() {
            return fetch(`<?=ROOT?>/ajax/royalties/status`, { credentials: 'same-origin' })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (!data) {
                        applyNavbarStatus('navbar-royalty-status', ROYALTY_TEXTS.noData, 'navbar-status-muted');
                        return;
                    }
                    updateRoyaltyNavbar(data);
                })
                .catch(() => {
                    applyNavbarStatus('navbar-royalty-status', ROYALTY_TEXTS.noData, 'navbar-status-muted');
                });
        }


    </script>


<body data-app-mode="<?= $appMode ?>">
<div id="app">
    <?php $this->view("page_components/sidebar"); ?>


    <div id="main" class='layout-navbar'>
        <header class='mb-3'>
            <?php $this->view("page_components/navbar"); ?>
            <div id="notification-banner-container"></div>

            <script>
                document.addEventListener('DOMContentLoaded', async () => {
                    const notifications = await fetchNotifications();
                    renderNotifications(notifications);
                    loadLicenseNavbarStatus();
                    loadRoyaltyNavbarStatus();
                    setInterval(loadLicenseNavbarStatus, 60000);
                    setInterval(loadRoyaltyNavbarStatus, 60000);
                });
            </script>
        </header>
        <div id="main-content">
