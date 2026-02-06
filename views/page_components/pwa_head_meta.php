<link rel="manifest" href="<?= ROOT ?>/manifest.json">
<meta name="theme-color" content="#0d6efd">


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