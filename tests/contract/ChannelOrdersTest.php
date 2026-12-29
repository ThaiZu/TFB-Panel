<?php
declare(strict_types=1);

/** Les chiffres › Commandes et canaux: the day and the state of the webshop orders (services/ShopDashboard/channel_figures.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// A new shop number for each case below: a reading kept for one case is never used by another.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://channels-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

date_default_timezone_set('Europe/Brussels');
$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

/** `orders`: a list, [] for the 404 of TF Buddy without any order, null when it does not answer. */
$api = new class extends ApiClient {
    public ?array $orders = [];
    public array $till = [];
    public ?array $tickets = [];
    public array $calls = [];
    public function __construct() {}
    private function answer(string $path): array
    {
        $this->calls[] = $path;
        parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
        if (str_contains($path, '/client-orders')) {
            if ($this->orders === null) return ['code' => 500, 'data' => null];
            return $this->orders === [] ? ['code' => 404, 'data' => ['description' => 'NO_ORDERS_FOUND']] : ['code' => 200, 'data' => $this->orders];
        }
        if (str_contains($path, '/transactions')) return $this->tickets === null ? ['code' => 500, 'data' => null] : ['code' => 200, 'data' => $this->tickets[$q['date']] ?? []];
        if (str_contains($path, '/daily-summary')) {
            $days = [];
            for ($d = $q['date']; $d <= $q['through']; $d = SD\dayPlus($d, 1)) $days[$d] = isset($this->till[$d]) ? [['hour_from' => '10:00', 'transactions_qty' => 5, 'income' => $this->till[$d]]] : [];
            return ['code' => 200, 'data' => ['days' => $days]];
        }
        return ['code' => 500, 'data' => null];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array { $a = $this->answer($path); return $a + ['success' => $a['code'] === 200]; }, $endpoints);
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        return $this->answer($endpoint) + ['type' => 'application/json'];
    }
};
$shop = 1;
$ask = static function (array $query, string $path = '/exploitation/canaux') use ($api, &$shop): array {
    http_response_code(200); $api->calls = []; $_GET = $query;
    ShopDashboard::open($api, $shop, null);
    return ShopDashboard::handle('GET', $path);
};
ShopDashboard::open($api, $shop, null);
$today = date('Y-m-d'); $day = static fn (int $n): string => SD\dayPlus($today, $n);
$order = static fn (int $id, string $when, ?int $ticket, float $value, array $more = []): array => $more + ['id' => $id, 'id_shop' => 1, 'is_webshop' => true, 'fulfilment_mode' => 'collect',
    'payment_status' => 'paid', 'order_status' => 'new', 'id_order_status' => 1, 'pick_up_datetime' => $when . ':00', 'id_transaction' => $ticket, 'total_value' => $value, 'products' => []];
$ticket = static fn (int $id, string $d, float $value): array => ['id' => $id, 'insert_timestamp' => $d . ' 10:00:00', 'total_gross_amount_after_discount' => $value];
$row = static fn (array $answer, string $d): array => array_column($answer['serie'], null, 'j')[$d];

// 1. 50 € paid three days ago and collected two days ago; 40 € paid today for tomorrow; 30 € paid and collected yesterday.
$api->orders = [$order(1, $day(-2) . ' 12:00', 101, 50), $order(2, $day(1) . ' 12:00', 102, 40), $order(3, $day(-1) . ' 12:00', 103, 30)];
$api->till = [$day(-3) => 300, $day(-2) => 200, $day(-1) => 130, $today => 140];
$api->tickets = [$day(-3) => [$ticket(101, $day(-3), 50)], $today => [$ticket(102, $today, 40)], $day(-1) => [$ticket(103, $day(-1), 30)]];
foreach ([-3 => [250.0, 0.0], -2 => [200.0, 50.0], -1 => [100.0, 30.0], 0 => [100.0, 0.0]] as $n => [$counter, $web]) {
    $j = $ask(['date' => $day($n)])['jour'];
    $check($j['comptoir'] === $counter && $j['webshop'] === $web, "Day $n: the till loses the order the day it was paid, the webshop has it the day it is collected: " . json_encode($j));
}
$check($ask(['date' => $today])['demain'] === ['n' => 1, 'ca' => 40.0], 'The order paid today is announced for tomorrow');

// 2. The same over a period, also when the order was paid before it or is collected after it.
$p = $ask(['du' => $day(-2), 'au' => $today]);
$check($row($p, $day(-2))['comptoir'] === 200.0 && $row($p, $day(-1))['comptoir'] === 100.0 && $row($p, $today)['comptoir'] === 100.0, 'Day by day: ' . json_encode($p['serie']));
$check($p['periode']['comptoir'] === 400.0 && $p['periode']['webshop'] === 80.0 && $p['aVenir']['n'] === 0, 'The period: ' . json_encode($p['periode']));

// 3. The months: the day by day and the month agree on the counter.
$shop = 2; $month = substr($today, 0, 7); $previous = SD\rptMoisPlus($month, -1); $last = date('Y-m-t', strtotime($previous . '-01')); $first = $month . '-01';
$api->orders = [$order(1, $first . ' 12:00', 201, 50)]; $api->till = [$last => 300, $first => 200]; $api->tickets = [$last => [$ticket(201, $last, 50)]];
$m = $ask(['mois' => $month, 'n' => '2'], '/exploitation/canaux-mois');
$of = static fn (array $rows, string $d): array => array_column($rows, null, 'j')[$d];
$check($of($m['jours']['precedent'], $last)['comptoir'] === 250.0 && $of($m['jours']['courant'], $first)['comptoir'] === 200.0, 'Across two months: ' . json_encode([$of($m['jours']['precedent'], $last), $of($m['jours']['courant'], $first)]));
$check(array_column($m['historique'], 'ccN') === [0, 1], 'The order counts in the month it is collected');

// 4. Tickets that cannot be read: the order leaves the till the day it is collected, as before.
$shop = 3; $api->orders = [$order(1, $day(-2) . ' 12:00', 101, 50)]; $api->till = [$day(-2) => 200]; $api->tickets = null;
$check($ask(['date' => $day(-2)])['jour']['comptoir'] === 150.0, 'Without the tickets');

// 5. The states are those of the Orders screen: a ticket of an online payment does not say the order was collected.
$shop = 4; $api->tickets = []; $api->till = [];
$states = [
    [$order(1, $today . ' 23:59', 101, 10), 'à préparer'],
    [$order(2, $today . ' 00:00', 102, 10), 'à préparer'],
    [$order(3, $today . ' 00:01', 103, 10, ['order_status' => 'picked_up', 'id_order_status' => 3]), 'remise'],
    [$order(4, $today . ' 00:02', 104, 10, ['order_status' => 'delivered', 'fulfilment_mode' => 'delivery']), 'livrée'],
    [$order(5, $today . ' 00:03', 105, 10, ['order_status' => 'in_production', 'id_order_status' => 5]), 'en préparation'],
    [$order(6, $today . ' 00:04', 106, 10, ['order_status' => 'completed', 'id_order_status' => 2]), 'prête'],
    [$order(7, $today . ' 00:05', null, 10, ['payment_status' => 'pending']), 'paiement en attente'],
    [$order(8, $today . ' 00:06', null, 10, ['order_status' => 'unpicked', 'id_order_status' => 4]), 'pas retirée'],
    [$order(9, $today . ' 00:07', 109, 10, ['order_status' => 'out_for_delivery', 'id_order_status' => 0, 'fulfilment_mode' => 'delivery']), 'en route'],
    [$order(10, $today . ' 00:08', 110, 10, ['is_webshop' => false, 'payment_status' => null]), 'remise'],
    [$order(11, $today . ' 23:58', 111, 10, ['is_webshop' => false, 'payment_status' => null]), 'à préparer'],
    [$order(12, $today . ' 00:09', null, 10, ['non_collection_id_reason' => 2]), null],
    [$order(13, $day(-1) . ' 12:00', 113, 10), null],
];
$api->orders = array_column($states, 0);
$r = $ask(['date' => $today]); $read = array_column($r['liste'], 'statut', 'tx') + array_column($r['liste'], 'statut', 'quand');
foreach ($states as [$o, $expected]) {
    if ($expected === null) continue;
    $state = $read[substr($o['pick_up_datetime'], 0, 16)] ?? 'absent';
    $check($state === $expected, 'Order ' . $o['id'] . ": $state instead of $expected");
}
$check(count($r['liste']) === 11 && $r['aPreparer'] === 4, 'Four orders to prepare, the cancelled one left out: ' . $r['aPreparer']);
$check(array_column($ask(['date' => $day(-1)])['liste'], 'statut') === ['remise'], 'Paid online, its day over: collected');

// 6. No order at all is not a failure of TF Buddy, and a failure is not « no order ».
$shop = 5; $api->orders = []; $api->till = [$today => 80];
foreach ([['date' => $today], ['du' => $day(-6), 'au' => $today]] as $q) {
    $r = $ask($q);
    $check($r['indispo'] === false && $r['liste'] === [] && ($r['jour'] ?? $r['periode'])['comptoir'] === 80.0, 'No order: ' . json_encode($r['source']));
}
$check(array_filter($api->calls, static fn (string $c): bool => str_contains($c, '/transactions')) === [], 'Without a paid order, the tickets of the period are not read');
$shop = 6; $api->orders = null;
$check($ask(['date' => $today])['indispo'] === true, 'TF Buddy does not answer');

echo "PASS: channel orders ($checks checks)\n";
