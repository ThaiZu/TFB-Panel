const CACHE_NAME = 'tfbuddy-panel-v4';
const OFFLINE_URL = '/panel/offline.html';
const ASSETS_TO_PRECACHE = [
    '/panel/offline.html',
    '/panel/assets/css/bootstrap.css',
    '/panel/assets/vendors/bootstrap-icons/bootstrap-icons.css',
    '/panel/assets/css/app.css',
    '/panel/assets/css/snackbarStyle.css',
    '/panel/assets/css/custom.css',
    '/panel/assets/js/bootstrap.bundle.min.js',
    '/panel/assets/js/functions.js',
    '/panel/assets/js/modules.js',
    '/panel/assets/js/modules/api.js'
];
// ── Install: precache core assets
self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            return cache.addAll(ASSETS_TO_PRECACHE);
        }).then(() => self.skipWaiting())
    );
});
// ── Activate: remove old caches
self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(
                keys
                    .filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});
// ── Fetch
self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;
    const url = new URL(event.request.url);
    // Never intercept auth, logout, or API calls
    if (
        url.pathname.startsWith('/panel/Auth') ||
        url.pathname.startsWith('/panel/auth') ||
        url.pathname.startsWith('/panel/logout') ||
        url.pathname.startsWith('/panel/ajax/') ||
        url.pathname.startsWith('/api/')
    ) {
        return;
    }
    // Cache-first for static assets (CSS, JS, fonts, images)
    if (url.pathname.match(/\.(css|js|woff2?|ttf|eot|svg|png|jpg|jpeg|gif|ico)$/)) {
        event.respondWith(
            caches.match(event.request).then(cached => {
                return cached || fetch(event.request).then(response => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone)).catch(() => {});
                    }
                    return response;
                });
            })
        );
        return;
    }
    // Network-first for HTML pages, fall back to cached version or offline page
    event.respondWith(
        fetch(event.request).catch(() => {
            return caches.match(event.request).then(cached => cached || caches.match(OFFLINE_URL));
        })
    );
});
