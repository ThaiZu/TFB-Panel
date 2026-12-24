<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
$root = dirname(__DIR__, 2);
$layout = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/vendors/bootstrap-icons/bootstrap-icons.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css"></head><body class="fb-ui" style="padding:16px">{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/franchise_ui.twig' => $layout]), new Twig\Loader\FilesystemLoader($root . '/views')]), ['strict_variables' => true, 'autoescape' => 'html']);
foreach (['pl', 'en', 'fr', 'it', 'nl'] as $language) {
    $t = json_decode(file_get_contents($root . '/public/resources/lang/page/' . $language . '/webshop-settings.json'), true, 512, JSON_THROW_ON_ERROR);
    $html = $twig->render('webshop-settings/index.twig', ['root' => '/panel', 'csrf' => 'fixture-csrf', 'asset_version' => 'test', 'translations' => $t, 'timezones' => ['Europe/Brussels', 'Europe/Warsaw', 'America/New_York']]);
    if (!str_contains($html, $t['ws_day_7']) || !str_contains($html, $t['ws_exceptions_help']) || !str_contains($html, $t['ws_product_cutoffs']) || !str_contains($html, 'data-pickup-cutoffs')) throw new RuntimeException('Missing localized settings in ' . $language);
    if (!str_contains($html, 'data-special-dialog') || !str_contains($html, $t['ws_special_season'])) throw new RuntimeException('Missing special days in ' . $language);
    if (!str_contains($html, $t['ws_products_offline']) || !preg_match('~<a href="#ws-products" data-ws-tab hidden>~', $html) || !preg_match('~<details class="fb-card" id="ws-products" data-section="products" hidden>~', $html)) throw new RuntimeException('Products must be localized and hidden at first in ' . $language);
    file_put_contents('/tmp/panel-webshop-settings-fixture-' . $language . '.html', $html);
    if ($language === 'pl') file_put_contents('/tmp/panel-webshop-settings-fixture.html', $html);
}
// The same products inside the dashboard screen (French only).
define('ROOT', '/panel');
foreach (['PanelDashboard', 'GlobalRegistry', 'FranchiseCsrf', 'functions'] as $file) require_once $root . '/core/' . $file . '.php';
require_once $root . '/services/ShopDashboard/ShopDashboardScreen.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
GlobalRegistry::set('user', new class { public function getIdShop(): int { return 3; } }); GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
putenv('PANEL_NEW_DASHBOARD=1');
$screen = App\User\Services\ShopDashboard\ShopDashboardScreen::data('webshop', 'pdb_webshop', 'reglages');
$labels = ['pdb_webshop' => 'Boutique en ligne', 'pdb_loading' => 'Chargement…', 'pdb_previous_page' => 'Ancienne page'];
$twig->getLoader()->getLoaders()[0]->setTemplate('layouts/franchise_ui.twig', str_replace('</head>', '{% block page_styles %}{% endblock %}</head>', $layout));
file_put_contents('/tmp/panel-webshop-dashboard-fixture.html', $twig->render('shop-dashboard/index.twig', $screen + ['root' => '/panel', 'translations' => $labels]));
echo "PASS: webshop settings Twig renders with strict variables in five languages\n";
