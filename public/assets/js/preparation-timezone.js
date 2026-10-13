(() => {
    document.querySelectorAll('[data-preparation-timezone]').forEach(select => {
        // A configured shop timezone always wins over the visiting employee's device.
        if (select.dataset.savedTimezone) return;
        try {
            const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if ([...select.options].some(option => option.value === detected)) select.value = detected;
        } catch (_) { /* Keep the explicit choice when detection is unavailable. */ }
    });
})();
