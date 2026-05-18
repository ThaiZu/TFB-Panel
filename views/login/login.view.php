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
    <title>Atelier by... management panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ROOT ?>/assets/css/bootstrap.css">
    <link rel="stylesheet" href="<?= ROOT ?>/assets/vendors/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= ROOT ?>/assets/css/app.css">
    <link rel="stylesheet" href="<?= ROOT ?>/assets/css/pages/auth.css">
    <style>
        :root {
            --background-color: <?= $backgroundColor ?>;
        }
        body {
            background-color: var(--background-color) !important;
        }
        @media (max-width: 576px) {
            .form-control-xl {
                padding: 0.75rem 1rem;
                font-size: 1rem;
            }
            .btn-lg {
                padding: 0.75rem;
                font-size: 1rem;
            }
        }
    </style>
    <?php require __DIR__ . '/../page_components/pwa_head_meta.php'; ?>
    <script>
        // ── Strażnik trybu desktopowego ──────────────────────────────────────────
        // Uruchamia się SYNCHRONICZNIE w <head>, przed renderingiem DOM.
        // Jeśli aplikacja jest otwarta w trybie standalone (zainstalowana PWA)
        // i użytkownik NIE wymusił trybu desktopowego (prefer_desktop=1),
        // ustawia app_mode=pwa i przeładowuje stronę → serwer wyświetli widok PWA.
        (function guardDesktopMode() {
            var preferDesktop = document.cookie.indexOf('prefer_desktop=1') > -1;
            var isStandalone =
                (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
                window.navigator.standalone === true;
            if (!preferDesktop && isStandalone) {
                document.cookie = 'app_mode=pwa; path=/; max-age=2592000; samesite=Lax';
                window.location.reload();
            }
        })();
    </script>
</head>
<body>
<div id="auth">
    <div class="row min-vh-100 align-items-center">
    <div class="col-md-4 col-sm-1"></div>
        <div class="col-12 col-sm-10 col-md-6 col-lg-4 d-flex justify-content-center justify-content-center">
            <div class="card border border-light-secondary shadow-sm shadow-md-lg w-100">
                <div class="row">
                    <div class="col-12 col-sm-8">
                        <h4 class="mx-4 mt-4 text-dark text-center text-sm-start">
                            Logging into the franchise panel
                        </h4>
                    </div>
                    <div class="col-12 col-sm-4 text-center text-sm-end">
                        <img class="float-end mx-4 mt-4 d-none d-sm-block"
                             src="<?= SHARED_FILES_URL ?>/franchise-images/admin-login-logo.jpg"
                             width="60" height="60">
                    </div>
                    <div class="col-12">
                        <div class="card-content">
                            <div class="card-body px-3 py-4-5">
                                <form method="POST">
                                    <div class="form-group position-relative has-icon-left mb-4">
                                        <input type="text"
                                               class="form-control form-control-xl <?= !empty($errors['login']) ? "is-invalid" : "" ?>"
                                               name="login" placeholder="Login">
                                        <div class="form-control-icon">
                                            <i class="bi bi-person"></i>
                                        </div>
                                    </div>
                                    <?php if (!empty($errors['login'])): ?>
                                        <div class="invalid-feedback">
                                            <i class="bx bx-radio-circle"></i>
                                            This is invalid state.
                                        </div>
                                    <?php endif; ?>
                                    <div class="form-group position-relative has-icon-left mb-4">
                                        <?php if (!empty($errors['password'])): ?>
                                            <div class="invalid-feedback">
                                                <i class="bx bx-radio-circle"></i>
                                                <?= $errors['password'] ?>
                                            </div>
                                        <?php endif; ?>
                                        <input type="password"
                                               class="form-control form-control-xl <?= !empty($errors['password']) ? "is-invalid" : "" ?>"
                                               name="password" placeholder="Password">
                                        <div class="form-control-icon">
                                            <i class="bi bi-shield-lock"></i>
                                        </div>
                                    </div>
                                    <button class="btn btn-dark btn-block btn-lg shadow-lg mt-5">Log in</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 text-center my-4">
            <a href="<?= ROOT ?>">Franchisee</a> | <a href="<?= ROOT_ADMIN ?>">Admin</a> | <a href="<?= ROOT_SUPPLIER ?>">Supplier</a>  | <a href="<?= ROOT_CONSULTANT ?>">Consultant</a>
        </div>
    </div>
</div>
</body>
<script>
    (function detectAndStoreAppMode() {
        var isMobile = window.matchMedia
            ? window.matchMedia('(max-width: 767px)').matches
            : (screen.width <= 767);
        var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) ||
            window.navigator.standalone === true;
        const detectedMode = (isMobile || isStandalone) ? 'pwa' : 'panel';
        const storedMode = getCookie('app_mode');
        if (!storedMode || storedMode !== detectedMode) {
            fetch('/panel/app-context/mode', {
                method: 'POST',
                credentials: 'include',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ appMode: detectedMode })
            });
        }
    })();
    function getCookie(name) {
        return document.cookie
            .split('; ')
            .find(row => row.startsWith(name + '='))
            ?.split('=')[1];
    }
</script>
<?php require __DIR__ . '/../page_components/pwa_sw.php'; ?>
</html>
