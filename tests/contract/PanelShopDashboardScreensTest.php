<?php
/** Orders, deliveries, production, till, invoices, costs, royalties, reports, products, purchases, clients, offers, team, marketing, online shop, support, settings, sales figures, analysis, task and briefing screens of the new shell: behind the switch, French only, one shop, protected writes. */
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/PanelDashboard.php';
require_once $root . '/core/GlobalRegistry.php';
require_once $root . '/core/FranchiseCsrf.php';
require_once $root . '/core/MailboxCookie.php';
require_once $root . '/core/functions.php';
require_once $root . '/services/ShopDashboard/ShopDashboardScreen.php';
use App\User\Services\ShopDashboard\ShopDashboardScreen as Screen;
$check = function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
$user = fn(int $shop) => new class($shop) { public function __construct(private int $shop) {} public function getIdShop(): int { return $this->shop; } };

// 1. When the previous page stays.
GlobalRegistry::set('user', $user(3)); GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
putenv('PANEL_NEW_DASHBOARD=0');
$check(Screen::data('orders', 'pdb_orders') === null, 'Switch off: previous page');
putenv('PANEL_NEW_DASHBOARD=1');
$check(is_array(Screen::data('orders', 'pdb_orders')), 'Switch on: new screen');
foreach (['nl', 'en', 'it', 'pl'] as $lang) {
    GlobalRegistry::set('lang_code', $lang);
    $check(Screen::data('orders', 'pdb_orders') === null, "No French screen for $lang");
}
GlobalRegistry::set('lang_code', 'fr'); $_GET['classic'] = '1';
$check(Screen::data('orders', 'pdb_orders') === null, 'The previous page stays reachable');
$_GET = ['date_from' => '2026-12-01', 'date_to' => '2026-12-22'];
$check(Screen::data('reports', 'pdb_reports', 'marge') === null, 'The forms of the previous pages keep their own answer');
$_GET = []; GlobalRegistry::set('user', $user(0));
$check(Screen::data('orders', 'pdb_orders') === null, 'No screen without a shop');
GlobalRegistry::set('user', $user(3));

// 2. What the page receives.
$_GET = ['date' => '2026-12-22"><script>', 'route' => '7x'];
$data = Screen::deliveries('sites');
$check($data['screenConfig']['page'] === 'sites' && $data['screenConfig']['shop'] === 3, 'Page and shop come from the server');
$check($data['screenConfig']['date'] === null && $data['screenConfig']['route'] === null, 'Invalid parameters are dropped');
$check(Screen::deliveries(['x'])['screenConfig']['page'] === 'tournees', 'An unknown tab opens the routes');
foreach (['orders', 'deliveries', 'production', 'till', 'invoices', 'costs', 'royalties', 'reports', 'products', 'materials', 'supplier-orders', 'stock', 'complaints',
    'clients', 'offers', 'competitors', 'competition', 'team', 'marketing', 'webshop', 'support', 'settings', 'figures', 'growth', 'analysis', 'qr', 'tasks', 'action-plan', 'briefing', 'loyalty', 'promotions', 'order-form', 'cards', 'previews'] as $screen) {
    foreach (array_merge(...array_values(array_intersect_key(Screen::data($screen, 'pdb_orders'), ['screenStyles' => 1, 'screenScripts' => 1]))) as $asset) {
        $check(is_file($root . '/public/assets/' . strtok($asset, '?')), "Missing asset $asset");
    }
}

// 2 bis. The phone version: the screens the application shows, in the layout of the phone, with links of the Panel only.
GlobalRegistry::set('appMode', 'pwa'); $_GET = [];
$phone = Screen::data('phone', 'pdb_ops', Screen::phonePage('ctrl'));
$check($phone['phone'] === true && $phone['screenConfig']['page'] === 'ctrl' && $phone['screenConfig']['shop'] === 3, 'The phone screen opens on the asked tab');
$check(Screen::phonePage('x') === 'ops' && Screen::phonePage(['x']) === 'ops' && Screen::phonePage(null) === 'ops', 'An unknown tab opens the day');
$check(str_contains(implode(' ', $phone['screenStyles']), 'phone.css') && str_contains((string) end($phone['screenScripts']), 'phone.js'), 'Styles and script of the phone');
foreach (array_merge($phone['screenStyles'], $phone['screenScripts']) as $asset) $check(is_file($root . '/public/assets/' . strtok($asset, '?')), "Missing asset $asset");
foreach ($phone['screenConfig']['urls'] as $url) $check(str_starts_with($url, '/panel/'), "A link of the phone leaves the Panel: $url");
$check(Screen::data('orders', 'pdb_orders')['phone'] === true && Screen::data('team', 'pdb_team') === null, 'Orders have a phone version, the team keeps its page');
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html', 'strict_variables' => false]);
$labels = json_decode(file_get_contents("$root/public/resources/lang/page/fr/page_components.json"), true, 512, JSON_THROW_ON_ERROR);
$html = $twig->render('shop-dashboard/index.twig', $phone + ['root' => '/panel', 'lang_code' => 'fr', 'translations' => $labels, 'user' => ['idShop' => 3], 'shopContext' => ['shop_name' => '<b>Halle'], 'shellAssetVersions' => []]);
$check(str_contains($html, 'data-sd-shops') && !str_contains($html, 'data-pdb-group') && !str_contains($html, '<b>Halle'), 'The layout of the phone, without the menu of the computer');
if (getenv('PHONE_HTML')) file_put_contents(getenv('PHONE_HTML'), $html);
$_GET = ['classic' => '1']; $check(Screen::data('phone', 'pdb_ops', 'ops') === null, 'The previous phone page stays reachable');
$_GET = []; GlobalRegistry::set('lang_code', 'nl'); $check(Screen::data('phone', 'pdb_ops', 'ops') === null, 'French only on the phone too');
GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
$check(Screen::data('orders', 'pdb_orders')['phone'] === false, 'The computer keeps its layout');

// 3. The styles stay inside the screen.
$css = preg_replace('~/\*.*?\*/~s', '', file_get_contents($root . '/public/assets/css/shop-dashboard/dashboard.css') . file_get_contents($root . '/public/assets/css/shop-dashboard/phone.css') . file_get_contents($root . '/public/assets/css/shop-dashboard/mailbox.css'));
$css = preg_replace('~@keyframes[^{]+\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}~', '', $css);
preg_match_all('~(?:^|[{}])\s*([^{}@]+)\{~', preg_replace('~@(?:media|supports|container)[^{]+\{~', '}', $css), $rules);
foreach ($rules[1] as $selectors) {
    foreach (preg_split('~(\((?:[^()]|(?1))*\))(*SKIP)(*F)|,~', $selectors) as $selector) $check(preg_match('~^(?:body:has\(#sd [^{]*\) )?#sd~', trim($selector)) === 1, 'Rule outside #sd: ' . trim($selector));
}

// 4. The data address: closed with the switch, protected writes, no way to pick another shop.
$controller = file_get_contents($root . '/controllers/Franchise/ShopDashboardController.php');
$check(str_contains($controller, 'PanelDashboard::enabled') && str_contains($controller, 'FranchiseCsrf'), 'Switch and form protection');
$gateway = file_get_contents($root . '/services/ShopDashboard/gateway.php');
$check(!preg_match('~\$_(GET|POST|REQUEST)\[.shop~', $gateway . $controller), 'The shop is never read from the request');
foreach (glob($root . '/public/assets/js/shop-dashboard/*.js') as $file) {
    $check(!str_contains(file_get_contents($file), 'api/cockpit'), 'No call to the dashboard server: ' . basename($file));
}

// 5. Every previous page of the till, invoices, costs, royalties and reports hands over to its new screen.
foreach ([
    'Sale/TransactionController' => ['till', 1], 'Sale/SalesCorrectionController' => ['till', 1], 'Sale/SalesAnomalyController' => ['till', 1],
    'Shop' => ['costs', 1], 'Royalty/RoyaltyController' => ['royalties', 1], 'Document/SalesReportController' => ['reports', 4],
    'Analysis/RevenueController' => ['reports', 1], 'Analysis/EvaluationController' => ['reports', 1], 'Analysis/InsightController' => ['reports', 1],
] as $file => [$screen, $times]) {
    $source = file_get_contents($root . "/controllers/$file.php");
    $check(substr_count($source, "ShopDashboardScreen::data('$screen'") === $times, "$file opens $screen");
}
$check(str_contains(file_get_contents($root . '/public/assets/js/shop-dashboard/reports.js'), 'data-act="export"'), 'The detailed sales export stays reachable');

// 6. Products and purchases: same handover, and the "new order" address has a method behind it.
foreach (['Product/PriceController' => 'products', 'Product/SaleDiagnosticController' => 'products', 'Product/AvailabilityPeriodController' => 'products', 'Product/StockController' => 'products',
    'Product/Evidence/WasteController' => 'products', 'Material/MaterialController' => 'materials', 'Material/OrderController' => 'supplier-orders', 'Material/RequisitionController' => 'supplier-orders',
    'Material/InventoryController' => 'stock', 'Material/Stocktaking/StocktakingController' => 'stock', 'Material/Complaint/ComplaintController' => 'complaints'] as $file => $screen) {
    $check(str_contains(file_get_contents($root . "/controllers/$file.php"), "ShopDashboardScreen::data('$screen'"), "$file opens $screen");
}
$check(str_contains(file_get_contents($root . '/controllers/Material/OrderController.php'), 'function newOrder('), 'The new order page exists');
$check(preg_match('~MAX_PHOTO_BODY~', $controller) === 1, 'Photos have their own size limit');
foreach (['zxing-reader.iife.js', 'LICENSE'] as $needle) {
    $check((bool) array_filter(glob($root . '/public/assets/vendors/zxing/*'), fn($f) => str_starts_with(basename($f), strtok($needle, '.')) || basename($f) === $needle), "Barcode reader: $needle");
}
$check(is_array(Screen::data('products', 'pdb_products', 'tarifs')) && count(array_filter(glob($root . '/public/assets/vendors/zxing/*.wasm'))) === 1, 'The barcode reader is served by the Panel');

// 7. Clients, offers, competitors, team, marketing, online shop, support and settings: same handover.
foreach (['Offer' => 'offers', 'Webshop/SettingsController' => 'webshop', 'Webshop/PaymentsController' => 'webshop', 'Shop/LabelPrinterController' => 'settings', 'Shop/ShopController' => 'settings',
    'Billing/BillingController' => 'settings', 'Me/ProfileController' => 'settings', 'Email/TemplateController' => 'settings'] as $file => $screen) {
    $check(str_contains(file_get_contents($root . "/controllers/$file.php"), "ShopDashboardScreen::data('$screen'"), "$file opens $screen");
}
foreach (['clients', 'competitors', 'competition', 'team', 'marketing', 'support'] as $screen) {
    $found = false;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/controllers', FilesystemIterator::SKIP_DOTS)) as $file) {
        $found = $found || str_contains(file_get_contents((string) $file), "ShopDashboardScreen::data('$screen'");
    }
    $check($found, "A page opens $screen");
}
$check(str_contains(file_get_contents($root . '/controllers/Me/ProfileController.php'), "\$_SERVER['REQUEST_METHOD'] === 'GET' && \$screen"), 'The profile form keeps its own answer');
$team = Screen::data('team', 'pdb_team', 'attendance');
$check($team['screenClassic'] === null && $team['screenConfig']['tabs']['pointages'] === '/panel/team/manage?tab=attendance' && str_contains(implode(' ', $team['screenScripts']), 'attendance.js'), 'The clockings are a tab of the team, without a previous page');
$check(isset(Screen::data('webshop', 'pdb_webshop', 'reglages')['specialDays']), 'The online shop receives the special days');

// 8. Sales figures, idle times, growth, analysis and QR codes: pages of the new shell only, without a previous page.
$check(str_contains(file_get_contents($root . '/controllers/Statistics/SalesStatisticsController.php'), "ShopDashboardScreen::data('figures', 'pdb_ops', 'ops')"), 'The day opens the new screen');
$check(Screen::data('figures', 'pdb_ops', 'ops')['screenClassic'] !== null && Screen::data('figures', 'pdb_week', 'semaine')['screenClassic'] === null, 'Only the day has a previous page');
$dispatcher = FastRoute\simpleDispatcher(require $root . '/core/Routes/Franchise/ShopDashboardRoutes.php');
foreach (['/statistics/week', '/statistics/month', '/statistics/year', '/statistics/idle-times', '/products/growth', '/analysis/products', '/marketing/qr-codes', '/production/sales-orders', '/tasks/today', '/tasks/action-plan', '/statistics/briefing',
    '/clients/loyalty', '/clients/cards', '/products/promotions', '/team/absences', '/team/rotations', '/team/bonus', '/finance/cash', '/finance/budget', '/finance/vault',
    '/marketing/order-form', '/marketing/business-cards', '/marketing/social', '/marketing/catalogue', '/mailbox', '/settings/mailbox', '/settings/messages', '/settings/email-footer', '/training'] as $path) {
    $check($dispatcher->dispatch('GET', $path)[0] === FastRoute\Dispatcher::FOUND, "Page $path");
}
// The mailbox: a preview until the server has its key, then the screen, which keeps nothing in the browser.
$mailbox = static fn (): array => Screen::data(...Screen::mailbox());
putenv('PANEL_MAILBOX_KEY'); unset($_ENV['PANEL_MAILBOX_KEY']); $shown = $mailbox();
$check([$shown['screenConfig']['screen'], $shown['screenConfig']['page']] === ['previews', 'boite'], 'Without a key the mailbox stays a preview');
$settings = Screen::data(...Screen::mailboxSettings());
$check([$settings['screenConfig']['screen'], $settings['screenConfig']['page'], $settings['screenConfig']['mailbox']] === ['settings', 'boite', false], 'Its settings say what is missing to open it');
putenv('PANEL_MAILBOX_KEY=' . base64_encode(str_repeat('k', 32))); $shown = $mailbox();
$check(str_contains(file_get_contents($root . '/controllers/Franchise/ShopFiguresController.php'), 'ShopDashboardScreen::mailbox()'), 'The page of the menu asks which one');
$check($shown['screenConfig']['screen'] === 'mailbox' && $shown['screenClassic'] === null, 'With a key the mailbox opens');
$check(!str_contains(json_encode($shown), base64_encode(str_repeat('k', 32))), 'The key stays on the server');
foreach ([...$shown['screenStyles'], ...$shown['screenScripts']] as $file) $check(is_file($root . '/public/assets/' . strtok($file, '?')), "Asset $file");
$check((bool) preg_grep('~css/shop-dashboard/mailbox\.css~', $shown['screenStyles']) && !preg_grep('~mailbox~', Screen::data('till', 'pdb_till')['screenStyles']), 'Its styles are loaded with it only');
$check(!preg_match('~(local|session)Storage~', file_get_contents($root . '/public/assets/js/shop-dashboard/mailbox.js')), 'No e-mail is kept in the browser');
$settings = Screen::data(...Screen::mailboxSettings());
$check([$settings['screenConfig']['screen'], $settings['screenConfig']['page'], $settings['screenConfig']['tabs']['boite'] ?? null] === ['settings', 'boite', ROOT . '/settings/mailbox'], 'The settings open on the mailbox');
$check($settings['screenConfig']['mailbox'] === true, 'And that the key is there');
$check((bool) preg_grep('~js/shop-dashboard/mailbox\.js~', $settings['screenScripts']) && (bool) preg_grep('~css/shop-dashboard/mailbox\.css~', $settings['screenStyles']) && $settings['screenClassic'] === null, 'With its form, and no previous page to go back to');
$check(str_contains(file_get_contents($root . '/views/page_components/dashboard_sidebar.twig'), "fr: '/settings/mailbox'"), 'The wheel leads there');
putenv('PANEL_MAILBOX_KEY');
$menu = file_get_contents($root . '/views/page_components/dashboard_navigation.twig');
$check(preg_match('~panel/api|api/cockpit~', $menu) === 0, 'No menu entry leaves the Panel');
$check(is_file($root . '/public/assets/vendors/qrcode/LICENSE'), 'The QR code library keeps its licence');

// 9. Order form and business card: what is printed is plain text, and the bank and mailbox of the shop stay in TF Buddy.
require_once $root . '/services/ShopDashboard/marketing.php';
$ns = 'App\\User\\Services\\ShopDashboard\\';
$check(($ns . 'printedText')('<p>Ingrédients : farine,&nbsp;beurre</p><p>&amp; œufs</p>', 'Tarte') === 'Farine, beurre & œufs', 'A description is plain text');
$check(($ns . 'printedText')('<b>Tarte</b>', 'tarte') === null, 'A description that repeats the name is not printed');
$check([($ns . 'printedWeight')('80'), ($ns . 'printedWeight')(1200), ($ns . 'printedWeight')(1920), ($ns . 'printedWeight')(0)] === ['80 g', '1,2 kg', '1920 g', null], 'Weights of a piece');
$check(($ns . 'plainName')('🎄 Noël  2026') === 'Noël 2026', 'A name is printed without its pictogram');
$check(preg_match('~\[\'(?:email_password|iban|bic)~i', file_get_contents($root . '/services/ShopDashboard/marketing.php')) === 0, 'No secret of the shop record is read');
$check(str_contains($menu, 'data-pdb-assistant') && str_contains(file_get_contents($root . '/public/assets/js/dashboard-shell.js'), '[data-fb-assistant-toggle]'), 'The assistant of the menu is the one of the Panel');
echo "PASS\n";
