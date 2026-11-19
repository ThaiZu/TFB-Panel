<?php
require_once __DIR__ . '/../../core/BrowserTelemetry.php';
// Legacy views rendered by Controller receive the same bounded configuration.
if (!empty($panelTelemetryJson)) {
    echo '<script id="panel-telemetry-config" type="application/json">' . $panelTelemetryJson . '</script>';
    echo '<script src="' . htmlspecialchars(ROOT, ENT_QUOTES, 'UTF-8') . '/assets/js/panel-telemetry.js?v='
        . htmlspecialchars((string)($panelTelemetryVersion ?? '1'), ENT_QUOTES, 'UTF-8') . '" defer></script>';
}
