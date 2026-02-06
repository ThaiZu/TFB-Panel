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
        #notification-banner-container {
            position: sticky;
            top: 0;
            z-index: 1050; /* powyżej navbar */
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

        const NOTIF_CACHE_KEY = 'notifications_cache';
        // const NOTIF_CACHE_TTL = 60 * 1000; // 60 sekund
        const NOTIF_CACHE_TTL = 60 * 1000; // 60 sekund
        const NOTIF_READ_KEY = 'notifications_read';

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

                unread.forEach(n => {
                    const li = document.createElement('li');
                    li.className = 'dropdown-item notification-item';
                    li.innerHTML = `
                <a class="d-flex align-items-center" href="#">
                    <div class="notification-text ms-4">
                        <p class="notification-title font-bold">${escapeHtml(n.title)}</p>
                        <p class="notification-subtitle font-thin text-sm">${n.message}</p>
                    </div>
                </a>
            `;
                    dropdown.appendChild(li);
                });
            }

            // 🔸 Wyczyść i zaktualizuj banner powyżej navbaru
            const bannerContainer = document.getElementById('notification-banner-container');
            if (bannerContainer) {
                bannerContainer.innerHTML = '';
                unread.forEach(n => {
                    const div = document.createElement('div');
                    div.className = `alert alert-${n.priority || 'info'} alert-dismissible fade show mb-0`;
                    div.dataset.id = n.id;
                    div.innerHTML = `
                <strong>${escapeHtml(n.title)}</strong>
                <div>${n.message || ''}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"
                    onclick="handleNotificationClick(${n.id})"></button>
            `;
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

        function handleNotificationClick(id) {
            markNotificationAsRead(id);
            // Odśwież widok po oznaczeniu
            fetchNotifications(true).then(renderNotifications);
            markNotificationAsReadServer(id);
        }

        async function markNotificationAsReadServer(id) {
            try {
                await api(`/ajax/notifications/${id}/read`, { method: "POST" });
            } catch (e) {
                console.warn("Nie udało się oznaczyć powiadomienia jako przeczytane na serwerze:", e);
            }
        }

        setInterval(async () => {
            const notifications = await fetchNotifications();
            renderNotifications(notifications);
        }, 60000); // co 60 sekund


    </script>
</head>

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
