<?php
/** The three printed lists of the customer order hub: filters, payment, numbering, totals, areas, escaping. No network. */
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/core/ApiClient.php';
require_once $root . '/repositories/Client/Order/OrderListRepository.php';
require_once $root . '/services/Client/OrderListService.php';

use App\User\Core\ApiClient;
use App\User\Repositories\Client\Order\OrderListRepository;
use App\User\Services\Client\OrderListService;

$checks = 0;
$check = function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) throw new RuntimeException($message);
    $checks++;
};

class OrderListFakeApi extends ApiClient
{
    public array $asked = [];
    public array $responses = [];
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $this->asked = $endpoints;
        return array_intersect_key($this->responses, $endpoints);
    }
}

$line = static fn(int $id, string $name, string $quantity, array $more = []): array => $more + ['id_product' => $id, 'name' => $name, 'quantity' => $quantity,
    'product_portion_type' => null, 'weight_grams' => null, 'note' => null];
$order = static fn(int $id, string $at, array $client, array $products, array $more = []): array => $more + ['id' => $id, 'id_shop' => 7, 'pick_up_datetime' => $at,
    'id_order_status' => 1, 'is_webshop' => false, 'payment_status' => null, 'id_transaction' => null, 'comment' => '', 'fulfilment_mode' => 'collect',
    'accepting_timestamp' => '2026-09-01 08:05:00', 'accepting_employee_display_name' => 'Lou T.', 'total_value' => 10.5,
    'client' => $client + ['company_name' => null, 'surname' => '', 'name' => '', 'phone' => ''], 'products' => $products];
$orders = [
    $order(1, '2026-09-07 12:00:00', ['surname' => 'ZOLA', 'name' => 'EMMA', 'phone' => '+32486123456'], [$line(10, 'Tarte', '1.000'), $line(20, 'Pain', '2.000')], ['comment' => 'Couper']),
    $order(2, '2026-09-07 09:30:00', ['surname' => 'Élan', 'name' => 'Marc', 'phone' => '0'], [$line(10, 'Tarte', '1.000', ['product_portion_type' => 'ONE_HALF'])], ['id_transaction' => 55, 'comment' => '<b>Sans noix</b>']),
    $order(3, '2026-09-07 10:00:00', ['company_name' => 'Bureau <x>'], [$line(30, 'Bûche 180⌀', '3.000')], ['is_webshop' => true, 'payment_status' => 'paid', 'id_order_status' => 3]),
    $order(4, '2026-09-08 08:00:00', ['surname' => 'MARIE', 'name' => 'Exemple'], [$line(99, 'Hors catalogue', '1.000')], ['comment' => 'PAYE']),
    $order(5, '2026-09-08 08:00:00', ['surname' => '.', 'name' => 'VICTORIA'], [$line(10, 'Tarte', '1.000')], ['comment' => 'non payé']),
    $order(6, '2026-09-07 08:00:00', ['surname' => 'AUTRE'], [$line(10, 'Tarte', '9.000')], ['id_shop' => 8]),
];
$category = static fn(int $id, string $name, ?int $area): array => ['category' => ['id' => $id, 'name' => $name, 'id_production_area' => $area]];
$catalogue = [['id' => 10] + $category(11000, 'Tartes', 2), ['id' => 20] + $category(12000, 'Pain', 2), ['id' => 30] + $category(41000, 'Bûches', null)];
$api = new OrderListFakeApi();
$api->responses = ['orders' => ['success' => true, 'code' => 200, 'data' => $orders], 'catalogue' => ['success' => true, 'code' => 200, 'data' => ['data' => $catalogue]]];
$lists = new OrderListService(new OrderListRepository($api));
$all = ['webshop', 'internal'];

$days = $lists->days('clients', 7, '2026-09-07', '2026-09-08', $all, 'orders');
$check($api->asked === ['orders' => '/shops/7/client-orders?date_from=2026-09-07&date_to=2026-09-08&include=products'], 'One read of the period, without the products of the shop');
$check(array_column($days, 'date') === ['2026-09-07', '2026-09-08'], 'One group per day');
$check(array_column($days[0]['orders'], 'last') === ['Bureau <x>', 'ÉLAN', 'ZOLA'], 'Alphabetical order without accents, other shops left out');
$check(array_column($days[0]['orders'], 'number') === [1, 2, 3] && $days[1]['orders'][0]['number'] === 1, 'Numbered from 1 each day');
$check([$days[1]['orders'][0]['last'], $days[1]['orders'][0]['first'], $days[1]['orders'][1]['last']] === ['EXEMPLE', 'Marie', 'VICTORIA'], 'Inverted and incomplete names');
$check($days[0]['orders'][2]['phone'] === '0486 12 34 56' && $days[0]['orders'][1]['phone'] === '', 'Phone numbers');
$check(array_column($days[0]['orders'], 'paid') === [true, true, false], 'Paid online or with a ticket');
$check(array_column($days[1]['orders'], 'paid') === [true, false], 'Paid by remark, but not "non payé"');
$check($days[0]['paid'] === 21.0 && $days[0]['due'] === 10.5, 'Amounts');
$check($days[0]['orders'][0]['taker'] === '' && $days[0]['orders'][1]['taker'] === 'Lou T.', 'Nobody took a web order');
$check($lists->days('clients', 7, '2026-09-07', '2026-09-08', ['webshop'], 'orders')[0]['count'] === 1, 'Source filter');
$check($lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'new')[0]['count'] === 2, 'Status filter');
// Before any file of the dashboard is loaded here: the service brings the rules of the channels itself.
$check($lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders', 'counter')[0]['count'] === 2, 'Channel filter');
$check($lists->days('clients', 7, '2026-09-07', '2026-09-08', [], 'orders') === [], 'No source, no order');

$day = $lists->days('products', 7, '2026-09-07', '2026-09-07', $all, 'orders')[0];
$check(array_column($day['categories'], 'name') === ['Bûches', 'Pain', 'Tartes'], 'Categories');
$check(array_column($day['categories'][2]['lines'], 'label') === ['Tarte', 'Tarte (1/2)'], 'A half has its own line');
$check($day['categories'][1]['lines'][0]['orders'] === [3 => '2'] && $day['categories'][0]['lines'][0]['label'] === 'Bûche 180Ø', 'Numbers of the client list');
$check($day['pieces'] === '7' && $day['different'] === 4, 'Totals');

$days = $lists->days('production', 7, '2026-09-07', '2026-09-08', $all, 'orders');
$check(array_column($days[0]['areas'], 'key') === ['bakery', 'pastry'], 'Areas; Bûches go to the pastry team');
$tart = $days[0]['areas'][0]['categories'][1]['lines'][0];
$check($tart['total'] === '1½' && $tart['slots'] === ['½', '', '1'], 'Halves are added, by pick-up time');
$check($tart['notes'] === [['quantity' => '½', 'text' => '<b>Sans noix</b>']] && $days[0]['areas'][0]['remarks'][0]['text'] === 'Couper', 'Remarks');
$check(array_column($days[1]['areas'], 'key') === ['bakery', 'other'] && $days[1]['areas'][1]['categories'][0]['name'] === '', 'A product outside the catalogue is not lost');
$check($days[1]['areas'][1]['categories'][0]['lines'][0]['notes'] === [], '"PAYE" is not for the production');

$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/views'), ['autoescape' => 'html', 'strict_variables' => true]);
$keys = null;
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $words = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/franchise.json"), true, 512, JSON_THROW_ON_ERROR);
    $keys ??= array_keys($words);
    $check(array_keys($words) === $keys, "Same translations ($lang)");
    $check(count(explode(',', $words['ol_weekdays'])) === 7 && count(explode(',', $words['ol_months'])) === 12, "Days and months ($lang)");
    foreach (OrderListService::KINDS as $kind) {
        $vars = ['root' => '/panel', 'lang_code' => $lang, 'translations' => $words, 'currency_symbol' => '€', 'kind' => $kind, 'errorKey' => null,
            'shopContext' => ['shop_name' => 'Test </style>', 'is_supervisor' => false, 'context_version' => 1],
            'readAt' => new DateTimeImmutable('2026-09-06 17:12'), 'backQuery' => 'date_from=2026-09-07&date_to=2026-09-08'];
        $html = $twig->render('franchise/order-list.twig', $vars + ['days' => $lists->days($kind, 7, '2026-09-07', '2026-09-08', $all, 'orders')]);
        $check(substr_count($html, '<h1>') === ($kind === 'production' ? 4 : 2), "$kind ($lang): one document per day or area");
        $check(!str_contains($html, '<b>Sans') && !str_contains($html, 'Bureau <x>') && !str_contains($html, 'Test </style>'), "$kind ($lang): escaped");
        $check(substr_count($html, '<tbody') === substr_count($html, '</tbody>'), "$kind ($lang): closed groups");
        if ($kind === 'production') $check(!str_contains($html, 'ZOLA') && !str_contains($html, '0486') && !str_contains($html, '€'), "No client data ($lang)");
        $failed = $twig->render('franchise/order-list.twig', array_replace($vars, ['errorKey' => 'franchise_load_error']) + ['days' => []]);
        $check(!str_contains($failed, 'window.print()'), "$kind ($lang): a failed load cannot be printed");
    }
}

// Composition text is per ordered line. The paper already carries the outer tray count.
$tray = static fn(int $count, int $club): array => $line(10, 'Plateau', (string)$count, [
    'configuration_text'=>"$count × ($club × Club, " . (20-$club) . " × Thon)", 'note'=>'Sans sel',
    'composition_snapshot'=>[['id_product'=>55,'name'=>'Club','quantity'=>$club],['id_product'=>56,'name'=>'Thon','quantity'=>20-$club]],
]);
$api->responses['orders']['data'] = [$order(9, '2026-09-07 10:00:00', [], [$tray(2, 12), $tray(1, 10), $tray(1, 12)], ['is_webshop'=>true])];
$client = $lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders')[0]['orders'][0];
$check($client['products'][0]['label'] === 'Plateau · 12 × Club, 8 × Thon' && $client['products'][0]['note'] === 'Sans sel', 'One composition per tray, independent note');
foreach (['products', 'production'] as $kind) {
    $day = $lists->days($kind, 7, '2026-09-07', '2026-09-07', $all, 'orders')[0];
    $lines = ($kind === 'products' ? $day : $day['areas'][0])['categories'][0]['lines'];
    $totals = array_column($lines, 'total', 'label');
    $check(count($lines) === 2 && $totals['Plateau · 12 × Club, 8 × Thon'] === '3' && $totals['Plateau · 10 × Club, 10 × Thon'] === '1', "$kind: group only equal compositions");
}

$api->responses['orders'] = ['success' => false, 'code' => 404, 'data' => ['description' => 'NO_ORDERS_FOUND']];
$check($lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders') === [], 'No order is not an error');
foreach ([[0, 502], [500, 502], [403, 403], [404, 502]] as [$code, $expected]) {
    $api->responses['orders'] = ['success' => false, 'code' => $code, 'data' => null];
    try { $lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders'); $thrown = 0; } catch (RuntimeException $e) { $thrown = $e->getCode(); }
    $check($thrown === $expected, "HTTP $code is never an empty list");
}

// The orders screen of the shop dashboard: the paper holds the orders of that screen, with its channels.
define('ROOT', '/panel');
foreach (['PanelDashboard', 'GlobalRegistry', 'FranchiseCsrf', 'functions'] as $file) require_once $root . '/core/' . $file . '.php';
use App\User\Controllers\Client\OrderListController;
use App\User\Services\ShopDashboard\{ShopDashboard, ShopDashboardScreen};
use function App\User\Services\ShopDashboard\{pcoJournee, pcoPeriode};
$raw = [
    $order(11, '2026-09-09 08:00:00', ['surname' => 'WEB'], [$line(10, 'Tarte', '1.000')], ['is_webshop' => true, 'payment_status' => 'paid']),
    $order(12, '2026-09-09 09:00:00', ['surname' => 'COMPTOIR'], [$line(10, 'Tarte', '1.000')]),
    $order(13, '2026-09-09 10:00:00', ['company_name' => 'Bureau du webshop'], [$line(10, 'Tarte', '4.000')], ['is_webshop' => true, 'id_client_department' => 5]),
    $order(14, '2026-09-09 11:00:00', ['company_name' => 'Bureau livré'], [$line(20, 'Pain', '2.000')], ['fulfilment_mode' => 'office']),
    $order(15, '2026-09-09 12:00:00', ['surname' => 'ANNULEE'], [$line(20, 'Pain', '9.000')], ['non_collection_id_reason' => 2]),
    $order(16, '2026-09-11 12:00:00', ['surname' => 'VENDREDI'], [$line(20, 'Pain', '1.000')]),
];
$api->responses['orders'] = ['success' => true, 'code' => 200, 'data' => $raw];
ShopDashboard::open($api, 7, null);
GlobalRegistry::set('user', new class { public function getIdShop(): int { return 7; } });
$opt = ['auto' => false, 'bureauDe' => [], 'siteDe' => [], 'aLivrer' => [], 'tourneesDemain' => []];
$empty = ['panel' => true, 'motif' => null, 'coupure' => '16:00', 'tfb' => ['ok' => true], 'toutes' => [], 'candidats' => new stdClass()];
$screen = $empty + pcoJournee($raw, [], [], '2026-09-09', '2026-09-08 09:00', $opt);
$controller = new class($lists) extends OrderListController {
    public array $seen = [];
    public function view($name, $data = []) { $this->seen = $data; }
};
$print = static function (array $query, string $kind = 'clients') use ($controller): array {
    $_GET = $query; http_response_code(200); $controller->$kind();
    return $controller->seen + ['code' => http_response_code()];
};
$ids = static function (array $days): array { $ids = array_merge(...array_map(static fn(array $day): array => array_column($day['orders'], 'id'), $days)); sort($ids); return $ids; };
$day = ['date_from' => '2026-09-09', 'date_to' => '2026-09-09'];
foreach (['all' => [11, 12, 13, 14], 'webshop' => [11], 'counter' => [12], 'office' => [13, 14]] as $channel => $expected) {
    $printed = $print($day + ['channel' => $channel]);
    $shown = array_column(array_filter($screen['commandes'], static fn(array $o): bool => $channel === 'all' || $o['canal'] === ['webshop' => 'webshop', 'counter' => 'comptoir', 'office' => 'bureau'][$channel]), 'id');
    sort($shown);
    $check($shown === $expected && $ids($printed['days']) === $expected, "Dashboard: the paper holds the orders on screen ($channel)");
    $check($printed['channel'] === $channel, "The paper knows its channel ($channel)");
}
$check($print($day + ['channel' => 'office'], 'products')['days'][0]['pieces'] === '6', 'Products of the offices only');
$check($ids($print(['date_from' => '2026-09-07', 'date_to' => '2026-09-13', 'channel' => 'all'])['days']) === [11, 12, 13, 14, 16], 'A whole week');
$check($print($day + ['channel' => 'all'])['backQuery'] === 'date=2026-09-09', 'Back to the screen, on its day');
$check($print(['date_from' => '2026-09-07', 'date_to' => '2026-09-13', 'channel' => 'all'])['backQuery'] === 'date=2026-09-07', 'Back to the first day of the week');
$mine = $print($day + ['channel' => 'all'])['days'];
$theirs = $print($day)['days'];
$check([$mine[0]['count'], $mine[0]['webshop'], $mine[0]['office']] === [4, 1, 2], 'The dashboard counts the offices apart');
$check([$theirs[0]['count'], $theirs[0]['webshop'], $theirs[0]['office']] === [5, 2, 0], 'The hub knows two sources');
// An invoice client owes nothing at the counter, and an office is delivered: the paper says what the screen says.
$later = ['company_name' => 'Client sur facture', 'can_deferral' => 1, 'payment_terms' => 30];
$api->responses['orders']['data'] = [$order(21, '2026-09-09 08:00:00', $later, [$line(10, 'Tarte', '1.000')], ['fulfilment_mode' => 'office']),
    $order(22, '2026-09-09 09:00:00', $later, [$line(10, 'Tarte', '1.000')], ['comment' => 'PAYE']), $order(23, '2026-09-09 10:00:00', ['surname' => 'COMPTOIR'], [$line(10, 'Tarte', '1.000')])];
$terms = $print($day + ['channel' => 'all'])['days'][0];
$check([$terms['paid'], $terms['invoiced'], $terms['due']] === [10.5, 10.5, 10.5], 'Paid, invoiced and to collect are three amounts');
$byId = array_column($terms['orders'], null, 'id');
$check([$byId[21]['invoiced'], $byId[22]['invoiced'], $byId[23]['invoiced']] === [true, false, false] && $byId[22]['paid'], 'Only an unpaid order of an invoice client is invoiced');
$check([$byId[21]['delivery'], $byId[23]['delivery']] === [true, false], 'An office order is a delivery');
$old = $print($day)['days'][0];
$check([$old['paid'], $old['invoiced'], $old['due']] === [10.5, 10.5, 10.5], 'The hub does not ask an invoice client for money either');
$check(!in_array(true, array_column($old['orders'], 'delivery'), true), 'The hub only marks a delivery');
$api->responses['orders']['data'] = $raw;
foreach (['bureau', '', ['office']] as $wrong) {
    $refused = $print($day + ['channel' => $wrong]);
    $check($refused['code'] === 422 && $refused['days'] === [] && $refused['errorKey'] === 'franchise_invalid_date', 'An unknown channel prints nothing');
}
$hub = $print($day + ['sources' => 'internal']);
$check($ids($hub['days']) === [12, 14, 15] && $hub['channel'] === 'all' && str_contains($hub['backQuery'], 'sources=internal'), 'The hub keeps its own filters');
$_GET = [];
foreach (['fr', 'nl', 'en', 'it', 'pl'] as $lang) {
    $words = json_decode(file_get_contents("$root/public/resources/lang/page/$lang/franchise.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach (OrderListService::KINDS as $kind) {
        $vars = ['root' => '/panel', 'lang_code' => $lang, 'translations' => $words, 'kind' => $kind, 'errorKey' => null, 'shopContext' => ['shop_name' => 'Test', 'is_supervisor' => false, 'context_version' => 1], 'readAt' => new DateTimeImmutable('2026-09-06 17:12'), 'backQuery' => ''];
        $data = ['days' => $print($day + ['channel' => 'office'], $kind)['days']];
        $heading = static fn(string $channel): string => preg_match_all('~<header class="document-head">.*?</header>~s', $twig->render('franchise/order-list.twig', $vars + $data + ['channel' => $channel]), $m) ? implode($m[0]) : '';
        if ($kind === 'clients') {
            [$web, $counter, $office] = [$words['ol_web'], $words['ol_counter'], $words['ol_office']];
            foreach ([[$mine, [1, 1, 2]], [$theirs, [2, 3, 0]]] as [$list, $expected]) {
                $html = $twig->render('franchise/order-list.twig', $vars + ['days' => $list, 'channel' => 'all']);
                $rows = array_map(static fn(string $word): int => preg_match_all('~order-list-indent">' . preg_quote($word, '~') . ' ~u', $html), [$web, $counter, $office]);
                $sum = "· $expected[0] " . mb_strtolower($web) . ", $expected[1] " . mb_strtolower($counter) . ($expected[2] ? ", $expected[2] " . mb_strtolower($office) : '');
                $check($rows === $expected && str_contains($html, $sum . '</div>'), "Origin of each order and their count ($lang)");
            }
            $html = $twig->render('franchise/order-list.twig', $vars + ['days' => [$terms], 'channel' => 'all']);
            $check(substr_count($html, '<div class="order-list-detail">' . mb_strtolower($words['ol_invoiced']) . '</div>') === 1 && substr_count($html, 'order-list-due') === 1
                && str_contains($html, '· 10,50 € ' . mb_strtolower($words['ol_invoiced'])), "An invoiced order is not to be collected ($lang)");
        }
        foreach (['webshop' => 'ol_web', 'counter' => 'ol_counter', 'office' => 'ol_office'] as $channel => $word) {
            $check(str_contains($heading($channel), ' · ' . $words[$word] . ' ·') && !str_contains($heading('all'), ' · ' . $words[$word] . ' ·'), "$kind ($lang): a partial list says so ($channel)");
        }
    }
}

// The screen itself, for panel-orders-dashboard-print-ui.cjs.
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
GlobalRegistry::set('lang_code', 'fr'); GlobalRegistry::set('appMode', 'panel');
putenv('PANEL_NEW_DASHBOARD=1');
$_GET = ['date' => '2026-09-09'];
$layout = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css">{% block page_styles %}{% endblock %}</head><body class="fb-ui" style="padding:16px">{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>';
$page = new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/franchise_ui.twig' => $layout]), new Twig\Loader\FilesystemLoader($root . '/views')]), ['strict_variables' => true, 'autoescape' => 'html']);
file_put_contents('/tmp/panel-orders-dashboard-fixture.html', $page->render('shop-dashboard/index.twig', ShopDashboardScreen::data('orders', 'pdb_orders')
    + ['root' => '/panel', 'translations' => ['pdb_orders' => 'Commandes', 'pdb_loading' => 'Chargement…', 'pdb_previous_page' => 'Ancienne page']]));
file_put_contents('/tmp/panel-orders-dashboard-data.json', json_encode(['jour' => $screen,
    'periode' => $empty + pcoPeriode($raw, [], [], '2026-09-07', '2026-09-13', '2026-09-08 09:00', $opt + ['roule' => [], 'noms' => []])], JSON_THROW_ON_ERROR));
echo "PASS: $checks printed order list checks\n";
