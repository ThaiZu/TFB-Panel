<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'));
$versions = [];
foreach (['tokens' => 'css/franchise-ui/tokens.css', 'ui' => 'css/franchise-ui/ui.css', 'navigation' => 'js/franchise-ui.js'] as $key => $asset) {
    $versions[$key] = substr(hash_file('sha256', $root . '/public/assets/' . $asset), 0, 12);
}
$layout = file_get_contents($root . '/views/layouts/base.twig');
preg_match_all('~<link[^>]+franchise-ui/[^>]+>~', $layout, $matches);
$styles = $twig->createTemplate(implode("\n", $matches[0]))->render(['root' => '/panel', 'shellAssetVersions' => $versions]);
if (!str_contains($styles, 'ui.css?v=' . $versions['ui'])) throw new RuntimeException('Layout must use current asset content version');
foreach (['panel', 'pwa'] as $mode) {
    $sidebar = $twig->render('page_components/sidebar.twig', ['root' => '/panel', 'shared_files_url' => '/shared-assets', 'appMode' => $mode, 'translations' => json_decode(file_get_contents($root . '/public/resources/lang/page/pl/page_components.json'), true)]);
    if (str_contains($sidebar, 'dripicons-graduation')) throw new RuntimeException('Training section must be absent: ' . $mode);
    if (str_contains($sidebar, 'disabled-sidebar-item') || str_contains($sidebar, '/Product/pricing')) throw new RuntimeException('Placeholder remains');
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $sidebar);
    $xpath = new DOMXPath($dom);
    if ($xpath->query('//div[@id="sidebar"]//a')->length !== $xpath->query('//div[@id="sidebar"]//ul[@class="menu"]//a')->length + ($mode === 'panel' ? 3 : 1)) throw new RuntimeException('Sidebar links escaped menu: ' . $mode);
    if ($xpath->query('//ul[@class="menu"]//a[@href="/panel/webshop/settings"]')->length !== 1) throw new RuntimeException('Missing settings link');
    $urls = [];
    foreach ($xpath->query('//ul[@class="menu"]//a') as $link) {
        if (trim($link->textContent) === '') throw new RuntimeException('Missing link label');
        $url = $link->getAttribute('href');
        if ($url === '#') continue;
        // An entry with tabs opens its first tab, which is also listed below it.
        if ($link->hasAttribute('data-nav-tabbed')) {
            if ($url !== $xpath->query('../ul[@class="fb-nav-tab-list"]//a', $link)->item(0)?->getAttribute('href')) throw new RuntimeException('Tabbed entry must open its first tab: ' . $url);
            continue;
        }
        if (isset($urls[$url])) throw new RuntimeException('Duplicate navigation URL: ' . $url);
        $urls[$url] = true;
    }
    if ($mode === 'panel') {
        if ($xpath->query('//ul[@class="menu"]/li[contains(@class, "sidebar-item")]')->length !== 12) throw new RuntimeException('Expected 12 top-level sidebar entries');
        if ($xpath->query('//ul[@class="menu"]/li[@class="fb-nav-heading"]')->length !== 3) throw new RuntimeException('Expected 3 sidebar groups');
        if ($xpath->query('//a[@data-nav-tabbed]')->length !== 4 || $xpath->query('//ul[@class="fb-nav-tab-list"]//a')->length !== 16) throw new RuntimeException('Expected 4 entries with 16 tabs');
        if ($xpath->query('//div[@class="fb-rail-account"]/a[@href="/panel/me" or @href="/panel/Auth/logout"]')->length !== 2) throw new RuntimeException('Missing account links');
        foreach (['/statistics/sales', '/materials', '/materials/price-list', '/Document/invoice/overview', '/invoices/generated', '/cases/requests', '/notifications/history', '/webshop/payments', '/royalties', '/billing'] as $url) {
            if (!isset($urls['/panel' . $url])) throw new RuntimeException('Missing destination: ' . $url);
        }
    }
    file_put_contents('/tmp/panel-navigation-' . $mode . '.html', '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/css/app.css">' . $styles . '</head><body class="fb-shell fb-ui">' . $sidebar . '<div id="main"><a href="/panel/client-orders">Orders</a></div><script src="/panel/assets/js/franchise-ui.js"></script></body></html>');
}
file_put_contents('/tmp/panel-shell-styles.html', $styles);
echo "PASS: sidebar hierarchy and content-version styles in panel and PWA\n";
