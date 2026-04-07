<link rel="manifest" href="<?= ROOT ?>/manifest.json">
<meta name="theme-color" content="#0d6efd">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="TFBuddy">
<link rel="apple-touch-icon" href="<?= ROOT ?>/icons/icon-192.png">

<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/panel/sw.js', {
                scope: '/panel/'
            })
                .then(reg => {
                    // console.log('SW registered', reg.scope);
                })
                .catch(err => {
                    console.error('SW registration failed', err);
                });
        });
    }
</script>