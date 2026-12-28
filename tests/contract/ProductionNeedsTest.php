<?php
declare(strict_types=1);

/** Production › Ventes et commandes: what left the shop and what to plan (services/ShopDashboard/production_needs.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://needs-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

/** Each day sells 10 loaves, 2 quiches in four halves, and one candle a week on Mondays; closed on Sundays (404). */
$api = new class extends ApiClient {
    public array $calls = [];
    public array $down = [];
    public ?array $orders = [];
    public array $more = [];
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->calls[] = $path;
            parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
            foreach ($this->down as $part) if (str_contains($path, $part)) return ['success' => false, 'data' => null, 'code' => 500];
            if (str_contains($path, '/products/waste')) return ['success' => true, 'code' => 200, 'data' => ['products' => [['id_product' => 1, 'product_name' => 'Pain', 'category_name' => 'Pains', 'waste_qty' => 6],
                ['id_product' => 8, 'product_name' => 'Flan', 'category_name' => 'Pains', 'waste_qty' => 2]]]];
            $d = $q['date_from'];
            if (date('N', strtotime($d)) === '7') return ['success' => false, 'code' => 404, 'data' => ['description' => 'NO_SALES']];
            $line = static fn (int $id, string $name, string $group, string $cat, float $sold, float $whole): array => ['product_id' => $id, 'product_name' => $name, 'group_name' => $group, 'category_name' => $cat, 'sold_qty' => $sold, 'full_product_equivalent' => $whole];
            $L = [$line(1, 'Pain', 'Boulangerie', 'Pains', 10 + ($this->more[$d] ?? 0), 10 + ($this->more[$d] ?? 0)), $line(2, 'Quiche', 'Traiteur', 'Quiches', 4, 2)];
            if (date('N', strtotime($d)) === '1') $L[] = $line(3, 'Bougie', 'Épicerie', 'Fêtes', 0.4, 0.4);
            return ['success' => true, 'code' => 200, 'data' => ['data' => $L]];
        }, $endpoints);
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $this->calls[] = $endpoint;
        if (str_contains($endpoint, 'client-orders')) {
            if ($this->orders === null) return ['code' => 500, 'type' => 'application/json', 'data' => null];
            return $this->orders === [] ? ['code' => 404, 'type' => 'application/json', 'data' => ['description' => 'NO_ORDERS_FOUND']] : ['code' => 200, 'type' => 'application/json', 'data' => $this->orders];
        }
        return ['code' => 200, 'type' => 'application/json', 'data' => ['data' => ['representative_name' => 'Atelier by Test - Exemple']]];
    }
};
$shop = 7;
$ask = static function (array $query) use ($api, &$shop): array {
    http_response_code(200); $api->calls = [];
    $_GET = $query;
    ShopDashboard::open($api, $shop, null);
    return ShopDashboard::handle('GET', '/dashboard/production/besoins');
};
$order = static fn (int $id, string $taken, string $collected, ?int $ticket, array $lines, array $more = []): array => $more + ['id' => $id, 'id_shop' => 7, 'id_order_status' => 1, 'order_status' => 'new', 'accepting_timestamp' => $taken . ' 10:00:00',
    'pick_up_datetime' => $collected . ' 09:00:00', 'id_transaction' => $ticket, 'client' => ['name' => 'Secret'],
    'products' => array_map(static fn (array $l): array => ['id_product' => $l[0], 'name' => $l[1], 'quantity' => (string) $l[2], 'product_portion_type' => $l[3] ?? null], $lines)];
ShopDashboard::open($api, 7, null);
$today = SD\rptAujourdhui(); $day = static fn (int $n): string => SD\dayPlus($today, $n);
$monday = SD\dayPlus($today, -13 - (int) date('N', strtotime($today))); // the Monday two full weeks ago
$at = static fn (int $n): string => SD\dayPlus($monday, $n);

// 1. The questions refused.
foreach ([['vue' => 'vendu', 'du' => $day(-3), 'au' => $today], ['vue' => 'vendu', 'du' => $day(-63), 'au' => $day(-1)], ['vue' => 'prevoir', 'du' => $day(-1), 'au' => $day(1)],
    ['vue' => 'prevoir', 'du' => $day(1), 'au' => $day(15)], ['vue' => 'vendu', 'du' => $day(-1), 'au' => $day(-3)], ['vue' => 'vendu', 'du' => ['x'], 'au' => '']] as $q) {
    $check(isset($ask($q)['error']) && http_response_code() === 400 && $api->calls === [], 'A refused question reads nothing');
}

// 2. An order counts the day it is collected, whenever it was paid; portions are parts of a product.
$check(SD\needsPaidDays([['2026-12-26', '2026-12-12', 30, '', []], ['2027-01-01', '2026-12-26', 20, '', []], ['2026-12-24', '2026-12-20', 10, '', []], ['2026-12-24', '2026-12-20', 0, '', []]])
    === [2 => '2026-12-20', 1 => '2026-12-26', 0 => '2026-12-26'], 'Paid when taken, or when collected');
$api->orders = [
    $order(1, $at(0), $at(3), 101, [[1, 'Pain', 6]]),                         // paid on Monday, collected on Thursday
    $order(2, $at(1), $at(2), 102, [[2, 'Quiche', 2, 'ONE_HALF']]),           // one quiche in two halves
    $order(3, $at(1), $at(2), 103, [[1, 'Pain', 50]], ['non_collection_id_reason' => 2]), // cancelled
    $order(4, $at(1), $at(2), null, [[1, 'Pain', 40]]),                       // never paid nor collected
    $order(5, $at(2), $day(2), 104, [[1, 'Pain', 4], [9, 'Galette', 3]]),     // paid, still to collect
    $order(6, $at(2), $day(2), null, [[9, 'Galette', 1]]),
];
$D = $ask(['vue' => 'vendu', 'du' => $at(0), 'au' => $at(6)]);
$of = static function (array $D, string $name): ?array { foreach ($D['groupes'] as $g) foreach ($g['lignes'] as $l) if ($l['nom'] === $name) return $l + ['fam' => $g['nom']]; return null; };
$bread = $of($D, 'Pain');
// 60 sold; 6 leave Monday for Thursday; the 4 paid on Wednesday are still to collect.
$check($bread['vendu'] === 56.0 && $bread['cmd'] === 6.0 && $bread['jours'] === [4.0, 10.0, 6.0, 16.0, 10.0, 10.0, null], 'Bread by day: ' . json_encode($bread));
$quiche = $of($D, 'Quiche');
$check($quiche['vendu'] === 12.0 && $quiche['cmd'] === 1.0 && $quiche['jours'][1] === 1.0 && $quiche['jours'][2] === 3.0, 'Halves of a quiche: ' . json_encode($quiche));
$check($bread['jete'] === 6.0 && $bread['pct'] === 9.7 && $of($D, 'Flan')['vendu'] === 0.0 && $of($D, 'Flan')['fam'] === 'Boulangerie' && $of($D, 'Flan')['pct'] === 100.0, 'The waste, also of a product not sold');
$check($D['commandes'] === 2 && $D['familles'] === ['Boulangerie', 'Traiteur', 'Épicerie'] && $D['total']['vendu'] === 68.4 && $D['total']['jours'][6] === null, 'The totals');
$check(!str_contains(json_encode($D), 'Secret'), 'No name of a client');
$check(count(array_filter($api->calls, static fn ($c) => str_contains($c, 'include=products'))) === 1, 'The orders are read with their products');
$one = $ask(['vue' => 'vendu', 'du' => $at(0), 'au' => $at(6), 'fam' => 'Traiteur']);
$check(count($one['groupes']) === 1 && $one['total']['vendu'] === 12.0 && $one['familles'] === $D['familles'] && $api->calls === [], 'One family, from what was read');

// 3. To plan: the usual sale at the counter plus the orders.
$D = $ask(['vue' => 'prevoir', 'du' => $day(1), 'au' => $day(7)]);
$bread = $of($D, 'Pain'); $galette = $of($D, 'Galette'); $sunday = 7 - (int) date('N', strtotime($today)) ?: 7;
$check($galette['jours'][1] === [4.0, 4.0] && $galette['total'] === 4.0 && $galette['comptoir'] === 0.0 && $galette['fam'] === 'Autres' && end($D['groupes'])['nom'] === 'Autres', 'A product only ordered, paid or not');
$check($bread['jours'][1][1] === 4.0 && $bread['jours'][$sunday - 1][0] - $bread['jours'][$sunday - 1][1] === 0.0, 'Nothing is planned at the counter on the closing day');
$check($bread['total'] === $bread['comptoir'] + $bread['cmd'] && $bread['total'] === array_sum(array_column($bread['jours'], 0)), 'The days add up to the total');
$check($of($D, 'Bougie') === null && $D['peu'] === 1 && $D['commandes'] === 2 && count($D['jours']) === 7, 'A product sold now and then is counted, not planned');

// 4. The files hold the table of the screen.
$T = SD\needsTable(7, SD\needsAsked($_GET)); [$titles, $formats, $widths, $lines, $total] = SD\needsColumns($T);
$check(count($titles) === 12 && count($formats) === 12 && count($widths) === 12 && count($lines[0]) === 12 && count($total) === 12 && $titles[11] === 'Total' && $total[11] === $D['total']['total'], 'Columns to plan');
$sheets = SD\needsSheets($T, 'Exemple');
$check(count($sheets) === 2 && count($sheets[1]['lignes']) === 2 && count($sheets[1]['entetes']) === count($sheets[1]['lignes'][0]) && str_starts_with(SD\xlsxClasseur($sheets), 'PK'), 'The orders have their own sheet');
$S = SD\needsTable(7, SD\needsAsked(['vue' => 'vendu', 'du' => $at(0), 'au' => $at(6)])); [$titles, , , $lines, $total] = SD\needsColumns($S);
$check(count($titles) === 13 && count($lines[0]) === 13 && count($total) === 13 && $lines[0][1] === 'Pain' && $lines[0][2] === 56.0, 'Columns sold');
foreach ([$T, $S] as $x) { $html = SD\needsPage($x, ['nom' => 'Atelier by Test - Exemple']); $check(str_contains($html, 'Boulangerie') && str_contains($html, 'Pain') && !str_contains($html, 'Secret'), 'The printed page'); }

// 5. A day not read is said; what was read is kept, and the reading goes on from there.
$shop = 8; $api->down = [$at(4)];
$D = $ask(['vue' => 'vendu', 'du' => $at(0), 'au' => $at(6)]);
$check($D['encours'] && $D['lus'] === 6 && $D['jours'] === 7 && !isset($D['total']), 'No figure while a day is missing');
$_GET['format'] = 'csv'; $file = ShopDashboard::handle('GET', '/dashboard/production/besoins/document');
$check(isset($file['error']) && http_response_code() === 502, 'No file while a day is missing');
$api->down = []; $D = $ask(['vue' => 'vendu', 'du' => $at(0), 'au' => $at(6)]);
$check(!$D['encours'] && count($api->calls) === 1, 'Only the missing day is read again');
$shop = 9; $api->down = ['product-category-groups'];
$D = $ask(['vue' => 'prevoir', 'du' => $day(1), 'au' => $day(7)]);
$check($D['encours'] && $D['lus'] === 0 && count(array_filter($api->calls, static fn ($c) => str_contains($c, 'category-groups'))) === 2, 'TF Buddy is not pressed when it does not answer');
$api->down = []; $api->orders = null; $shop = 10;
$check(isset($ask(['vue' => 'prevoir', 'du' => $day(1), 'au' => $day(7)])['error']) && http_response_code() === 502, 'Without the orders, nothing is planned');
$api->orders = []; $shop = 11; $D = $ask(['vue' => 'prevoir', 'du' => $day(1), 'au' => $day(1)]);
$check($D['ok'] && $D['total']['cmd'] === 0.0, 'No order at all is an answer');

echo "PASS: production needs ($checks checks)\n";
