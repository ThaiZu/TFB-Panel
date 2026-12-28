<?php
/** New Panel shell: closed by default, on for TEST and production, and every page of the current menu stays reachable. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/PanelDashboard.php';
use App\User\Core\PanelDashboard;
$check = function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };

// 1. The switch.
putenv('PANEL_NEW_DASHBOARD'); unset($_ENV['PANEL_NEW_DASHBOARD']);
$dir = sys_get_temp_dir() . '/panel-dashboard-' . bin2hex(random_bytes(6));
mkdir($dir . '/config', 0700, true);
$check(!PanelDashboard::enabled('panel', $dir), 'The shell must be off by default');
touch($dir . '/' . PanelDashboard::MARKER);
$check(PanelDashboard::enabled('panel', $dir), 'The marker file switches the shell on');
$check(!PanelDashboard::enabled('pwa', $dir), 'The menu of the new shell stays on the computer');
$check(PanelDashboard::phone('pwa', $dir) && !PanelDashboard::phone('panel', $dir), 'The same switch opens the phone version, in the application only');
putenv('PANEL_NEW_DASHBOARD=0');
$check(!PanelDashboard::enabled('panel', $dir), 'PANEL_NEW_DASHBOARD=0 wins over the marker');
$check(!PanelDashboard::phone('pwa', $dir), 'Switch off: the application keeps its pages');
unlink($dir . '/' . PanelDashboard::MARKER);
putenv('PANEL_NEW_DASHBOARD=1');
$check(PanelDashboard::enabled('panel', $dir), 'PANEL_NEW_DASHBOARD=1 switches the shell on');
$check(PanelDashboard::phoneFor('pwa', 'fr', 2) && !PanelDashboard::phoneFor('pwa', 'nl', 2) && !PanelDashboard::phoneFor('pwa', 'fr', 0), 'The phone version: French, with a shop');
putenv('PANEL_NEW_DASHBOARD=true');
$check(!PanelDashboard::enabled('panel', $dir), 'Any other value stays off');
putenv('PANEL_NEW_DASHBOARD'); rmdir($dir . '/config'); rmdir($dir);
$check(str_contains((string)file_get_contents($root . '/.gitignore'), '/' . PanelDashboard::MARKER), 'The marker must not be committed');
if (is_dir($root . '/.github/workflows')) {
    $check(str_contains(file_get_contents($root . '/.github/workflows/deploy-test.yml'), 'touch ' . PanelDashboard::MARKER), 'TEST must switch the shell on');
    $production = file_get_contents($root . '/.github/workflows/deploy-production.yml');
    $check(str_contains($production, 'touch ' . PanelDashboard::MARKER), 'Production must switch the shell on');
    $check(!str_contains($production, 'auto-replenishment.enabled'), 'The automatic SL Food order stays off in production');
}

// 2. The menu.
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html']);
$paths = function (string $html): array {
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    $urls = [];
    foreach ((new DOMXPath($dom))->query('//a[@href]') as $link) $urls[] = $link->getAttribute('href');
    return $urls;
};
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $translations = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/page_components.json"), true, 512, JSON_THROW_ON_ERROR);
    $context = ['root' => '/panel', 'appMode' => 'panel', 'translations' => $translations, 'user' => ['displayName' => '<b>Anna</b>', 'role' => 'x', 'idShop' => 2],
        'shopContext' => ['shop_name' => '<script>1</script>', 'is_supervisor' => false]];
    $new = $twig->render('page_components/dashboard_sidebar.twig', $context);
    $bar = $twig->render('page_components/dashboard_topbar.twig', $context);
    $check(!str_contains($new, '<b>Anna') && !str_contains($bar, '<script>1'), 'Names must be escaped');
    $sources = '';
    foreach (glob($root . '/views/page_components/dashboard_*.twig') as $file) $sources .= file_get_contents($file);
    preg_match_all("~key: '(\w+)'|translations\.pdb_(\w+)~", $sources, $keys, PREG_SET_ORDER);
    foreach ($keys as $key) $check(trim($translations['pdb_' . ($key[1] ?: $key[2])] ?? '') !== '', "Missing $lang label " . ($key[1] ?: $key[2]));
    $available = array_merge($paths($new), $paths($bar));
    foreach ($paths($twig->render('page_components/sidebar.twig', $context)) as $url) {
        if ($url === '#') continue;
        $found = array_filter($available, fn($item) => $item === $url || (!str_contains($url, '?') && strtok($item, '?') === $url));
        $check((bool)$found, "Page lost by the new menu: $url");
    }
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $new); $xpath = new DOMXPath($dom);
    $check($xpath->query('//button[@data-pdb-group]')->length === 7, 'Expected the 7 groups of the dashboard');
    $check($xpath->query('//*[contains(@class,"pdb-soon")]//ul[@class="fb-nav-tab-list"]//a')->length === 0, 'A grey entry must not hide a page');
    foreach ($xpath->query('//li[contains(@class,"pdb-soon")]') as $item) {
        $check($xpath->query('.//a', $item)->length === 0 && str_contains($item->textContent, $translations['pdb_building']), 'An entry without a page is grey and says so');
    }
}

// 3. The sign-in logo does not depend on the switch; the phone application keeps its page.
$login = json_decode(file_get_contents("$root/public/resources/lang/page/fr/login.json"), true, 512, JSON_THROW_ON_ERROR);
foreach ([[false, false, true], [true, false, true], [false, true, false]] as [$shell, $mobile, $logo]) {
    $html = $twig->render('login/panel_auth.twig', ['root' => '/panel', 'lang_code' => 'fr', 'translations' => $login, 'dashboardShell' => $shell, 'mobile_login' => $mobile,
        'pending' => false, 'auth_error' => null, 'auth_notice' => null, 'auth_csrf' => 'fixture', 'shellAssetVersions' => ['dashboardCss' => 'test']]);
    $check(str_contains($html, 'class="pa-logo"') === $logo, 'Sign-in logo: shell ' . (int)$shell . ', mobile ' . (int)$mobile);
}
// 4. The pages of the application that keep their own layout: the tabs of the dashboard with the phone version, their own menu without it.
$labels = json_decode(file_get_contents("$root/public/resources/lang/page/fr/page_components.json"), true, 512, JSON_THROW_ON_ERROR);
foreach ([false, true] as $phone) {
    $html = $twig->render('layouts/mobile_base.twig', ['root' => '/panel', 'lang_code' => 'fr', 'translations' => $labels, 'phoneShell' => $phone, 'user' => ['idShop' => 2], 'shopContext' => [], 'theme' => [], 'shellAssetVersions' => ['tokens' => 'test']]);
    $check(str_contains($html, '/panel/pwa?onglet=ctrl') === $phone && str_contains($html, '/panel/pwa/employees"') === !$phone, 'Menu of the application, phone version ' . (int) $phone);
    $check(str_contains($html, "p === ROOT + '/pwa' ||") === !$phone, 'The new dashboard opens as a whole page');
    $check(str_contains($html, '--pwa-accent:var(--fb-primary)') === $phone, 'Colours of the dashboard');
}
echo "PASS: new shell off by default, on for TEST and production, no page lost in 5 languages\n";
