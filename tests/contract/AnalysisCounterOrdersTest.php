<?php
declare(strict_types=1);

/** Analyse › Tous les produits: the pieces split between the counter and the client orders (services/ShopDashboard/analysis.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://analyse-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$day = static fn (int $back): string => date('Y-m-d', strtotime("-$back day"));

/** Each day of the period sells 20 loaves and 4 quiches; the catalogue gives their price and their recipe. */
$api = new class extends ApiClient {
    public array $calls = [];
    /** The orders TF Buddy answers; null: it does not answer. */
    public ?array $orders = [];
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->calls[] = $path;
            if (str_contains($path, '/products/available')) {
                return ['success' => true, 'code' => 200, 'data' => ['data' => [
                    ['id' => 1, 'portion_price_gross' => 2.0, 'portion_price_net' => 1.886792, 'tax_value_percent' => 6, 'recipe_cost_net' => 0.6],
                    ['id' => 2, 'portion_price_gross' => 10.0, 'portion_price_net' => 9.433962, 'tax_value_percent' => 6, 'recipe_cost_net' => 4.0]]]];
            }
            parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
            $n = (int) round((strtotime($q['date_to']) - strtotime($q['date_from'])) / 86400) + 1;
            $line = static fn (int $id, string $name, string $group, string $cat, float $sold, float $value): array => ['product_id' => $id,
                'product_name' => $name, 'group_name' => $group, 'category_name' => $cat, 'sold_qty' => $sold, 'sales_value' => $value, 'margin_status' => 'COMPLETE'];
            return ['success' => true, 'code' => 200, 'data' => ['data' => [$line(1, 'Pain', 'Boulangerie', 'Pains', 20.0 * $n, 40.0 * $n), $line(2, 'Quiche', 'Traiteur', 'Quiches', 4.0 * $n, 40.0 * $n)]]];
        }, $endpoints);
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        $this->calls[] = $endpoint;
        if (str_contains($endpoint, 'client-orders')) {
            if ($this->orders === null) return ['code' => 500, 'type' => 'application/json', 'data' => null];
            return $this->orders === [] ? ['code' => 404, 'type' => 'application/json', 'data' => ['description' => 'NO_ORDERS_FOUND']]
                : ['code' => 200, 'type' => 'application/json', 'data' => $this->orders];
        }
        return ['code' => 200, 'type' => 'application/json', 'data' => ['data' => ['representative_name' => 'Atelier by Test - Exemple']]];
    }
};

$shop = 21;
$ask = static function (array $query) use ($api, &$shop): array {
    http_response_code(200); $api->calls = [];
    $_GET = $query + ['shop' => (string) $shop];
    ShopDashboard::open($api, $shop, null);
    return ShopDashboard::handle('GET', '/dashboard/analyse/periode');
};
/** A collected order of the shop: its pick-up day and its lines. */
$order = static function (int $id, string $collected, array $lines, array $more = []) use (&$shop): array {
    return $more + ['id' => $id, 'id_shop' => $shop, 'id_order_status' => 3, 'order_status' => 'picked_up',
        'pick_up_datetime' => $collected . ' 11:30:00', 'issuing_timestamp' => $collected . ' 11:35:00', 'id_transaction' => 7000 + $id,
        'products' => array_map(static fn (array $l): array => ['id_product' => $l[0], 'quantity' => $l[1], 'name' => $l[2]], $lines)];
};

$du = $day(6); $au = $day(1);
$of = static fn (array $D, int $id): array => current(array_filter($D['produits'], static fn ($p) => $p['id'] === $id));

// 1. No order at all: every piece is sold at the counter.
$api->orders = [];
$D = $ask(['du' => $du, 'au' => $au]);
$check($D['commandesLues'] === true, 'The orders are read');
$check($of($D, 1)['qc'] === 0.0 && $of($D, 2)['qc'] === 0.0, 'Without an order, nothing is ordered');
$check(array_sum($of($D, 1)['q']) === 120.0, 'The pieces of the period');

// 2. The collected orders are taken out of the counter, product by product.
$shop = 22;
$api->orders = [$order(1, $day(5), [[1, 10, 'Pain'], [2, 2, 'Quiche']]), $order(2, $day(3), [[2, 3, 'Quiche']])];
$D = $ask(['du' => $du, 'au' => $au]);
$check($of($D, 1)['qc'] === 10.0 && $of($D, 2)['qc'] === 5.0, 'The pieces of the orders');
$check(array_sum($of($D, 1)['q']) - $of($D, 1)['qc'] === 110.0, 'The counter is what is left');

// 3. An order outside the period, a cancelled order and one not collected do not count.
$shop = 23;
$api->orders = [$order(3, $day(20), [[1, 5, 'Pain']]), $order(4, $day(4), [[1, 4, 'Pain']], ['non_collection_id_reason' => 2]),
    $order(5, $day(4), [[1, 6, 'Pain']], ['id_order_status' => 4, 'order_status' => 'unpicked', 'issuing_timestamp' => null, 'id_transaction' => 0])];
$D = $ask(['du' => $du, 'au' => $au]);
$check($of($D, 1)['qc'] === 0.0, 'Only the orders collected in the period count');

// 4. More ordered than sold: the counter never goes below zero.
$shop = 24;
$api->orders = [$order(6, $day(2), [[2, 400, 'Quiche']])];
$D = $ask(['du' => $du, 'au' => $au]);
$check($of($D, 2)['qc'] === 24.0 && array_sum($of($D, 2)['q']) - $of($D, 2)['qc'] === 0.0, 'The counter stays at zero');

// 5. TF Buddy does not give the orders: the figures stay, the split is said unknown.
$shop = 25; $api->orders = null;
$D = $ask(['du' => $du, 'au' => $au]);
$check($D['commandesLues'] === false && $of($D, 1)['qc'] === null, 'Without the orders, the split is not told');
$check(array_sum($of($D, 1)['q']) === 120.0, 'Without the orders, the pieces are still there');

// 6. The document carries the three columns and never a name of a client.
$shop = 26;
$api->orders = [$order(7, $day(5), [[1, 10, 'Pain']], ['client' => ['first_name' => 'Secret', 'last_name' => 'Client']])];
$_GET = ['shop' => (string) $shop, 'du' => $du, 'au' => $au];
ShopDashboard::open($api, $shop, null);
$D = ShopDashboard::handle('GET', '/dashboard/analyse/periode');
$html = SD_documentHtml($D);
$check(str_contains($html, 'Comptoir') && str_contains($html, 'Commandes') && str_contains($html, 'Pièces'), 'The three columns of the document');
$check(!str_contains($html, 'Secret'), 'No name of a client in the document');

/** The HTML of the document, without sending it. */
function SD_documentHtml(array $D): string
{
    return \App\User\Services\ShopDashboard\daDocumentHtml($D, 'Atelier by Test - Exemple');
}

echo "PASS: analysis counter and orders ($checks checks)\n";
