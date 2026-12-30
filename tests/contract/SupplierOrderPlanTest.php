<?php
declare(strict_types=1);

/** New supplier order: the dates of the supplier, what is on the way, the minimums from the last 6 weeks, and saving them. No network; everything is made up. */
namespace App\User\Core {
    final class ApiClient {
        public array $answers = []; public array $reads = []; public array $together = []; public array $down = [];
        public function getMany(array $paths, int $timeout = 25, int $parallel = 4): array { $o = []; $this->together[] = count($paths); foreach ($paths as $k => $p) { $this->reads[] = $p; $d = $this->answers[$p] ?? null; $down = $this->down[explode('?', $p)[0]] ?? null; $o[$k] = $down !== null ? ['success' => false, 'code' => $down, 'data' => null] : ['success' => $d !== null, 'code' => $d === null ? 500 : 200, 'data' => $d]; } return $o; }
        public array $writes = []; public array $codes = [];
        public function exchange(string $method, string $path, ?array $body = null, int $timeout = 25, bool $decode = true, ?string $language = null): array
        {
            if ($method !== 'GET') { $this->writes[] = [$method, $path, $body]; $code = $this->codes[$path] ?? 200; return ['code' => $code, 'data' => ['success' => $code === 200]]; }
            $this->reads[] = $path; $d = $this->answers[$path] ?? null;
            return ['code' => $d === null ? 500 : 200, 'data' => $d];
        }
    }
}

namespace App\User\Services\ShopDashboard {
define('API_BASE_URL', 'https://plan.test/v1');
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
$api = new \App\User\Core\ApiClient();
ShopDashboard::open($api, 3, 57);
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) { throw new \RuntimeException($message); } $checks++; };
$now = new \DateTimeImmutable('2026-12-30 09:34');   // a Wednesday
$sl = ['jours' => [2, 6], 'delai' => 0];

$p = achPeriode([], $sl, $now);
$check($p['livraison'] === '2027-01-02' && $p['tenir'] === '2027-01-05' && $p['jours'] === 6 && $p['debut'] === '2026-12-30', 'The next delivery, until the one after: 30/12 to 04/01 is 6 days');
$check(count($p['livraisons']) === 6 && $p['suites'][0] === '2027-01-05', 'Six deliveries to choose from');
$p = achPeriode(['livraison' => '2027-01-05', 'tenir' => '2027-01-12'], $sl, $now);
$check([$p['livraison'], $p['tenir'], $p['jours']] === ['2027-01-05', '2027-01-12', 13], 'Both chosen');
$p = achPeriode(['livraison' => '2027-01-03', 'tenir' => '2027-01-02'], $sl, $now);
$check([$p['livraison'], $p['tenir']] === ['2027-01-02', '2027-01-05'], 'A day without delivery, or one before it: the usual ones');
$p = achPeriode([], ['jours' => [2, 6], 'delai' => 96], $now);
$check([$p['livraison'], $p['tenir']] === ['2027-01-05', '2027-01-09'], 'The notice of the supplier is kept');
$p = achPeriode([], ['jours' => [], 'delai' => 0], $now);
$check([$p['livraison'], $p['tenir'], $p['jours']] === ['2026-12-30', '2027-01-06', 7], 'No delivery days known: a week');
$p = achPeriode([], ['jours' => [3], 'delai' => 0], $now);
$check([$p['livraison'], $p['tenir'], $p['jours']] === ['2026-12-30', '2027-01-06', 7], 'Once a week');

$order = static fn (int $id, string $due, array $lines) => ['id' => $id, 'expected_date' => $due, 'products' => $lines];
$line = static fn (int $id, float $packs, float $size, ?float $transit = null) => ['id_material' => $id, 'ordered_qty' => $packs, 'pack_size_in_base_unit' => $size] + ($transit === null ? [] : ['in_transit_qty' => $transit]);
$check(achEnRoute([$order(1, '2027-01-02', [$line(5, 2, 15), $line(6, 3, 6, 1)]), $order(2, '2026-12-29', [$line(5, 1, 15)])], '2026-12-30', '2027-01-05') == [5 => 45.0, 6 => 6.0], 'In base units; what is still on the way; a few days late still counts');
$check(achEnRoute([$order(1, '2026-11-02', [$line(5, 2, 15)]), $order(2, '2027-01-05', [$line(5, 2, 15)]), $order(3, '', [$line(5, 2, 15)])], '2026-12-30', '2027-01-05') === [], 'Forgotten for weeks, arriving too late, or without a date: not counted');

$rows = [['id_material' => 1, 'material_name' => 'Cake', 'category_name' => 'Cakes', 'unit_name' => 'pcs', 'usage_period' => 63], ['id_material' => 2, 'material_name' => 'Farine', 'usage_period' => 0], ['id_material' => 3, 'material_name' => 'Sans chiffre']];
$m = achMinimums($rows, [1 => 4.0]);
$check(count($m) === 2 && $m[0]['propose'] === 1.5 && $m[0]['actuel'] === 4.0 && $m[0]['vendu'] === 63.0, '63 in 42 days: 1.5 a day, beside the 4 of today');
$check($m[1]['propose'] === 0.0 && $m[1]['actuel'] === 0.0, 'Nothing used: 0; no figure: no proposal');

foreach (['besoin', 'consommation', 'photos'] as $page) { http_response_code(200); $_GET = []; $check((achRoute('GET', '/dashboard/achats/' . $page)['error'] ?? '') === 'shop manquant', $page . ' has its address'); }
foreach (['besoin', 'consommation'] as $page) { http_response_code(200); $_GET = ['shop' => 3]; $check((achRoute('GET', '/dashboard/achats/' . $page)['error'] ?? '') === 'fournisseur manquant', $page . ' asks for a supplier'); }
$check(isset(ACH_QUOI['minimums']), 'Saving several minimums has its address');

// The whole answer: the period follows the deliveries, and what is on the way is given line by line.
$today = date('Y-m-d'); $soon = date('Y-m-d', strtotime('+1 day'));
$api->answers = ['/material-suppliers/7/order-config' => ['data' => ['min_order_value' => 0]], '/shops/3/material-suppliers/7/delivery-terms' => ['data' => ['delivery_days' => [1, 2, 3, 4, 5, 6, 7], 'lead_time_hours' => 24]],
    '/shops/3/material-inventory' => ['data' => [['id_material' => 1, 'minimum_quantity_per_day' => 4, 'last_modified' => '2026-12-12 12:20:45']]],
    '/shops/3/orders?status=NEW,IN_TRANSIT' => ['data' => [['id' => 90, 'id_supplier' => 7, 'id_shop' => 3, 'expected_date' => $today], ['id' => 91, 'id_supplier' => 8, 'id_shop' => 3, 'expected_date' => $today]]],
    '/orders/90?include=products,in_transit' => ['data' => ['id' => 90, 'id_supplier' => 7, 'id_shop' => 3, 'expected_date' => $today, 'products' => [$line(1, 2, 15)]]],
    "/shops/3/material-suppliers/7/stock-minimum-items?requisition_period_days=2&beginning_of_period=$today&sales_forecast=100" => ['data' => [['id_material' => 1, 'material_name' => 'Cake', 'forecasted_usage' => 6, 'order_by_client' => 1, 'in_stock_quantity' => 165, 'qty_to_order' => 1]]],
    "/shops/3/material-suppliers/7/stock-minimum-items?requisition_period_days=42&beginning_of_period=$today&sales_forecast=100" => ['data' => $rows]];
$_GET = ['shop' => 3, 'fournisseur' => 7]; http_response_code(200);
$d = achRoute('GET', '/dashboard/achats/besoin');
$check(($d['ok'] ?? false) && $d['parametres'] == ['jours' => 2, 'debut' => $today, 'ventes' => 100, 'livraison' => $soon, 'tenir' => date('Y-m-d', strtotime('+2 days'))], 'The period asked to TF Buddy follows the deliveries');
$check($d['enRouteLu'] === true && $d['lignes'][0]['enRoute'] == 30 && $d['lignes'][0]['conso'] == 6 && !in_array('/orders/91?include=products,in_transit', $api->reads, true), 'Two packs of 15 on the way; another supplier is not read');
$check($api->together === [4, 2], 'Two waits: the terms, the stock and the orders, then the need with what is on the way');
$check(achRoute('GET', '/dashboard/achats/consommation')['ok'] && end($api->together) === 2, 'The 6 weeks and the stock at once');
foreach ([0 => 'injoignable', 500 => 'HTTP 500', 403 => 'HTTP 403', 401 => 'HTTP 401'] as $code => $why) {
    $api->down = ['/shops/3/material-suppliers/7/stock-minimum-items' => $code]; http_response_code(200); $e = achRoute('GET', '/dashboard/achats/besoin');
    $check($e['ok'] === false && str_contains($e['motif'], $why) && $e['refus'] === in_array($code, [401, 403], true) && !empty($e['magasinExpire']) === ($code === 401), 'The need cannot be read: said why, ' . $code);
}
$api->down = [];
$check($d['lignes'][0]['modif'] === '2026-12-12 12:20', 'When the stock last changed, to the minute');

// Two deliveries in one order: only where the supplier takes them. Without the field, on anything else, it is one.
$deliveries = static function ($v) use ($api): int {
    $api->answers['/material-suppliers/7/order-config'] = ['data' => $v === null ? ['min_order_value' => 0] : ['min_order_value' => 0, 'max_deliveries_per_order' => $v]];
    $_GET = ['shop' => 3, 'fournisseur' => 7]; http_response_code(200);
    return achRoute('GET', '/dashboard/achats/besoin')['conditions']['livraisons'];
};
$check($deliveries(2) === 2 && $deliveries('2') === 2, 'Two deliveries, said as a number or as text');
foreach ([null, 1, 0, 3, '', 'deux', true] as $v) { $check($deliveries($v) === 1, 'One delivery: ' . json_encode($v)); }
$api->answers['/material-suppliers/7/order-config'] = ['data' => ['min_order_value' => 0]];
$_GET = ['shop' => 3, 'fournisseur' => 7]; http_response_code(200); $d = achRoute('GET', '/dashboard/achats/besoin');
$inventory = $api->answers['/shops/3/material-inventory']; unset($api->answers['/shops/3/material-inventory']);
$e = achRoute('GET', '/dashboard/achats/besoin');
$check(($e['ok'] ?? false) && $e['lignes'][0]['modif'] === '', 'The inventory unreadable: no date, the need still comes');
$api->answers['/shops/3/material-inventory'] = $inventory;
unset($api->answers['/orders/90?include=products,in_transit']);
$d = achRoute('GET', '/dashboard/achats/besoin');
$check($d['enRouteLu'] === false && $d['lignes'][0]['enRoute'] == 0, 'An order that cannot be read: said, not guessed');
$d = achRoute('GET', '/dashboard/achats/consommation');
$check($d['jours'] === 42 && $d['lignes'][0]['propose'] === 1.5 && $d['lignes'][0]['actuel'] === 4.0, 'The 42 days before today');

// Saving: one call each, the refused ones by number, nothing invalid sent.
$save = static function (array $lines) use ($api): array { $api->writes = []; http_response_code(200); ShopDashboard::$body = ['lignes' => $lines]; return achRoute('POST', '/dashboard/achats/minimums'); };
$api->codes = ['/shops/3/material-inventory/2' => 422];
$d = $save([['matiere' => 1, 'minimum' => 1.5], ['matiere' => 2, 'minimum' => 0], ['matiere' => 3, 'minimum' => 2.25]]);
$check($d === ['ok' => true, 'faits' => [1, 3], 'refuses' => [2]] && $api->writes[0] === ['PATCH', '/shops/3/material-inventory/1', ['id_material' => 1, 'minimum_quantity_per_day' => 1.5]], 'Two saved, one refused');
foreach ([[], [['matiere' => 1, 'minimum' => -1]], [['matiere' => 1, 'minimum' => 500]], [['matiere' => 0, 'minimum' => 1]], [['matiere' => 1]], array_map(static fn ($i) => ['matiere' => $i, 'minimum' => 1], range(1, 26))] as $bad) {
    $d = $save($bad); $check(isset($d['error']) && $api->writes === [] && http_response_code() === 400, 'Invalid: nothing is sent');
}
$api->codes = ['/shops/3/material-inventory/1' => 403];
$d = $save([['matiere' => 1, 'minimum' => 1], ['matiere' => 2, 'minimum' => 1]]);
$check(isset($d['error']) && count($api->writes) === 1 && http_response_code() === 403, 'No right: said at once, no other call');
$api->codes = ['/shops/3/material-inventory/2' => 0];
$d = $save([['matiere' => 1, 'minimum' => 1], ['matiere' => 2, 'minimum' => 1], ['matiere' => 3, 'minimum' => 1]]);
$check($d['faits'] === [1] && $d['refuses'] === [2, 3] && count($api->writes) === 2, 'No answer half way: stops, and says what is not done');
echo "PASS: supplier order plan, $checks checks.\n";
}
