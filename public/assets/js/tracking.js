(function() {
    const buffer = [];
    const MAX_BUFFER = 20;
    const FLUSH_INTERVAL = 10000;
    let flushInterval = null;

    function trackEvent(action, details = {}) {
        buffer.push({
            action,
            details,
            url: window.location.pathname + window.location.search,
            ts: Date.now()
        })

        if (buffer.length >= MAX_BUFFER) flush();
    }

    function flush() {
        if (buffer.length === 0) return;

        const eventsToSend = buffer.splice(0, buffer.length);

        if (navigator.sendBeacon && document.visibilityState === "hidden") {

            const payload = JSON.stringify(eventsToSend);
            const blob = new Blob([payload], { type: "application/json" });
            navigator.sendBeacon('/panel/ajax/tracking', blob);
        } else {
            api('/ajax/tracking', {
                method: 'POST',
                data: eventsToSend
            });
        }
    }

    // expose globally
    window._track = trackEvent;

    // auto click tracking
    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-track]');
        if (t) {
            trackEvent('click', {
                track: t.getAttribute('data-track')
            });
        }
    });

    // start periodic flush
    flushInterval = setInterval(flush, FLUSH_INTERVAL);

    let pageStartTime = Date.now();

    window.addEventListener('beforeunload', () => {

        // 1) zatrzymaj timer (żeby flush nie odpalił się przypadkiem teraz)
        clearInterval(flushInterval);

        // 2) dopisz time_on_page
        const seconds = Math.round((Date.now() - pageStartTime) / 1000);
        buffer.push({
            action: 'time_on_page',
            details: { seconds },
            url: window.location.pathname,
            ts: Date.now()
        });

        // 3) flush tylko sendBeacon
        const payload = JSON.stringify(buffer);
        if (navigator.sendBeacon) {
            const blob = new Blob([payload], { type: 'application/json' });
            navigator.sendBeacon('/panel/ajax/tracking', blob);
        }

        // 4) NIE CZYŚCIMY BUFORA — strona i tak zaraz zniknie
    });

})();


window.addEventListener('load', () => {
    _track('page_view', {
        url: window.location.pathname,
        referrer: document.referrer
    });
});


