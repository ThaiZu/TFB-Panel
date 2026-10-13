<?php
/**
 * PWA Debug Page - tymczasowy plik diagnostyczny
 * Dostep: /panel/pwa-debug.php
 * USUN po zakonczeniu debugowania!
 */

// Odczyt cookie app_mode
$cookieAppMode = $_COOKIE['app_mode'] ?? '(brak)';

// Detekcja UA
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$isMobileUA = (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile|Tablet/i', $ua);

// Inne istotne cookies
$hasJwt = isset($_COOKIE['user_access_token']) ? 'TAK' : 'NIE';
$allCookies = $_COOKIE;

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PWA Debug</title>
<style>
  body { font-family: monospace; padding: 1rem; background: #1a1a2e; color: #eee; font-size: 14px; }
  h1 { color: #0d6efd; margin-bottom: 1rem; }
  .section { background: #16213e; border-radius: 8px; padding: 1rem; margin-bottom: 1rem; }
  .section h2 { color: #4fc3f7; font-size: 0.9rem; text-transform: uppercase; margin-bottom: 0.5rem; }
  .row { display: flex; gap: 1rem; margin-bottom: 0.3rem; }
  .label { color: #90caf9; min-width: 220px; }
  .value { color: #a5d6a7; word-break: break-all; }
  .value.bad { color: #ef9a9a; }
  .value.warn { color: #ffe082; }
  .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
  .badge-ok { background: #2e7d32; color: #fff; }
  .badge-bad { background: #c62828; color: #fff; }
  .badge-warn { background: #e65100; color: #fff; }
</style>
</head>
<body>
<h1>🔍 PWA Debug Panel</h1>

<div class="section">
  <h2>🖥️ Display Mode (JavaScript)</h2>
  <div class="row"><span class="label">Tryb wyświetlania:</span> <span id="display-mode" class="value warn">sprawdzanie...</span></div>
  <div class="row"><span class="label">navigator.standalone:</span> <span id="nav-standalone" class="value warn">sprawdzanie...</span></div>
  <div class="row"><span class="label">window.matchMedia standalone:</span> <span id="media-standalone" class="value warn">sprawdzanie...</span></div>
</div>

<div class="section">
  <h2>🍪 Cookies (PHP - server side)</h2>
  <div class="row">
    <span class="label">app_mode cookie:</span>
    <span class="value <?= $cookieAppMode === 'pwa' ? '' : 'bad' ?>"><?= htmlspecialchars($cookieAppMode) ?>
      <span class="badge <?= $cookieAppMode === 'pwa' ? 'badge-ok' : 'badge-bad' ?>">
        <?= $cookieAppMode === 'pwa' ? 'PWA ✓' : 'NIE PWA ✗' ?>
      </span>
    </span>
  </div>
  <div class="row">
    <span class="label">JWT token obecny:</span>
    <span class="value"><?= $hasJwt ?></span>
  </div>
  <?php foreach ($allCookies as $k => $v): ?>
  <div class="row">
    <span class="label"><?= htmlspecialchars($k) ?>:</span>
    <span class="value"><?= htmlspecialchars(substr($v, 0, 60)) ?><?= strlen($v) > 60 ? '...' : '' ?></span>
  </div>
  <?php endforeach; ?>
</div>

<div class="section">
  <h2>📱 User-Agent (PHP)</h2>
  <div class="row">
    <span class="label">Wykryty jako mobilny:</span>
    <span class="value <?= $isMobileUA ? '' : 'warn' ?>"><?= $isMobileUA ? 'TAK' : 'NIE (desktop UA)' ?>
      <span class="badge <?= $isMobileUA ? 'badge-ok' : 'badge-warn' ?>"><?= $isMobileUA ? 'mobile' : 'desktop' ?></span>
    </span>
  </div>
  <div class="row">
    <span class="label">User-Agent string:</span>
    <span class="value"><?= htmlspecialchars($ua) ?></span>
  </div>
</div>

<div class="section">
  <h2>🌐 Request Info</h2>
  <div class="row"><span class="label">URL (_GET[url]):</span> <span class="value"><?= htmlspecialchars($_GET['url'] ?? '(brak)') ?></span></div>
  <div class="row"><span class="label">REQUEST_URI:</span> <span class="value"><?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '') ?></span></div>
  <div class="row"><span class="label">HTTPS:</span> <span class="value"><?= htmlspecialchars($_SERVER['HTTPS'] ?? 'off') ?></span></div>
  <div class="row"><span class="label">SERVER_NAME:</span> <span class="value"><?= htmlspecialchars($_SERVER['SERVER_NAME'] ?? '') ?></span></div>
</div>

<div class="section">
  <h2>🔧 Akcje</h2>
  <button onclick="setCookiePwa()" style="padding:8px 16px;background:#0d6efd;color:#fff;border:none;border-radius:6px;cursor:pointer;margin-right:8px;">
    Ustaw app_mode=pwa i odśwież
  </button>
  <button onclick="setCookiePanel()" style="padding:8px 16px;background:#6c757d;color:#fff;border:none;border-radius:6px;cursor:pointer;margin-right:8px;">
    Ustaw app_mode=panel i odśwież
  </button>
  <button onclick="clearCookies()" style="padding:8px 16px;background:#dc3545;color:#fff;border:none;border-radius:6px;cursor:pointer;">
    Wyczyść app_mode cookie
  </button>
</div>

<div class="section">
  <h2>🚀 Szybkie linki</h2>
  <a href="/panel/pwa" style="color:#4fc3f7;display:block;margin-bottom:4px;">/panel/pwa (dashboard)</a>
  <a href="/panel/pwa/login" style="color:#4fc3f7;display:block;margin-bottom:4px;">/panel/pwa/login (login PWA)</a>
  <a href="/panel/Auth" style="color:#4fc3f7;display:block;">/panel/Auth (login desktop)</a>
</div>

<script>
  // Sprawdź tryb wyświetlania przez JS
  const isStandaloneMedia = window.matchMedia('(display-mode: standalone)').matches;
  const isStandaloneNav   = navigator.standalone === true;
  const isStandalone      = isStandaloneMedia || isStandaloneNav;

  document.getElementById('display-mode').textContent = isStandalone ? 'standalone (PWA) ✓' : 'browser (NIE PWA) ✗';
  document.getElementById('display-mode').className   = 'value ' + (isStandalone ? '' : 'bad');

  document.getElementById('nav-standalone').textContent = (navigator.standalone === undefined ? 'N/A (nie iOS)' : (navigator.standalone ? 'true ✓' : 'false'));
  document.getElementById('media-standalone').textContent = isStandaloneMedia ? 'true ✓' : 'false ✗';
  document.getElementById('media-standalone').className   = 'value ' + (isStandaloneMedia ? '' : 'bad');

  function setCookiePwa() {
    document.cookie = 'app_mode=pwa; path=/; max-age=2592000; samesite=Lax';
    location.reload();
  }
  function setCookiePanel() {
    document.cookie = 'app_mode=panel; path=/; max-age=2592000; samesite=Lax';
    location.reload();
  }
  function clearCookies() {
    document.cookie = 'app_mode=; path=/; max-age=0';
    location.reload();
  }
</script>
</body>
</html>