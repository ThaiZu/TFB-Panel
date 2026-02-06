<script>
    self.addEventListener('fetch', event => {
        const url = new URL(event.request.url);

        // NIE DOTYKAJ AUTH / API
        if (
            url.pathname.startsWith('/auth') ||
            url.pathname.startsWith('/logout') ||
            url.pathname.startsWith('/api')
        ) {
            return; // browser handles it normally
        }

        // Tylko GET
        if (event.request.method !== 'GET') return;

        event.respondWith(fetch(event.request));
    });

</script>