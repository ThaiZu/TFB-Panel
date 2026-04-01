<?php
$themeConfigPath = THEME_CONFIG_PATH . "/panel-theme-config.json";

if (file_exists($themeConfigPath)) {
    $themeConfig = json_decode(file_get_contents($themeConfigPath), true);
}
$backgroundColor = $themeConfig["background_color"] ?? "#ffffff";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= isset($pageTitle) ? $pageTitle : "Default Title"?></title>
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

        .alert-info {
            background-color: #e7f3fe;
            border-left: 5px solid #0dcaf0;
            color: black;
        }

        .alert-warning {
            background-color: #fff9e6;
            border-left: 5px solid #ffc107;
            color: black;
        }

        .alert-urgent,
        .alert-danger {
            background-color: #fde2e2;
            border-left: 5px solid #dc3545;
            color: black;
        }

        .badge-notification {
            position: absolute;
            right: 20px;
            padding: 3px;
        }

        #notification-banner-container {
            position: sticky;
            top: 0;
            z-index: 1200; /* wyżej niż navbar */
        }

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
                console.error('Błąd pobierania powiadomień:', e);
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
                    empty.textContent = 'Brak nowych powiadomień';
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
                    div.className = `alert alert-${n.priority || 'info'} alert-dismissible fade show mb-0`;
                    div.dataset.id = n.id;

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
                        actionBtn.textContent = n.action_label || 'Przejdź';
                        actionBtn.addEventListener('click', function (e) {
                            handleNotificationClick(n.id, actionUrl, e);
                        });
                        div.appendChild(actionBtn);
                    }

                    const closeBtn = document.createElement('button');
                    closeBtn.type = 'button';
                    closeBtn.className = 'btn-close';
                    closeBtn.setAttribute('data-bs-dismiss', 'alert');
                    closeBtn.setAttribute('aria-label', 'Close');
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
                console.warn("Nie udało się oznaczyć powiadomienia jako przeczytane na serwerze:", e);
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
                });
            </script>
        </header>
        <div id="main-content">
