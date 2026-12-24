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

$api->responses['orders'] = ['success' => false, 'code' => 404, 'data' => ['description' => 'NO_ORDERS_FOUND']];
$check($lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders') === [], 'No order is not an error');
foreach ([[0, 502], [500, 502], [403, 403], [404, 502]] as [$code, $expected]) {
    $api->responses['orders'] = ['success' => false, 'code' => $code, 'data' => null];
    try { $lists->days('clients', 7, '2026-09-07', '2026-09-07', $all, 'orders'); $thrown = 0; } catch (RuntimeException $e) { $thrown = $e->getCode(); }
    $check($thrown === $expected, "HTTP $code is never an empty list");
}
echo "PASS: $checks printed order list checks\n";
