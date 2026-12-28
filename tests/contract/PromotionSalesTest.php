<?php
declare(strict_types=1);

/** Ventes par catégorie › Promotions: the discounts found on the ticket lines (services/ShopDashboard/promotion_sales.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://promotions-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $calls = [];
    public array $down = [];
    public bool $lines = true;
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->calls[] = $path;
            foreach ($this->down as $part) if (str_contains($path, $part)) return ['success' => false, 'data' => null, 'code' => 403];
            return ['success' => true, 'code' => 200, 'data' => ['data' => $this->answer($path)]];
        }, $endpoints);
    }
    private function answer(string $path): array
    {
        if (str_contains($path, 'scheduled-product-discounts')) {
            $rule = static fn (int $id, string $name, string $type, float $value, array $products, array $categories, array $more = []): array => $more + ['id' => $id, 'name' => $name, 'discount_type' => $type, 'discount_value' => $value,
                'reward_product_ids' => $products, 'reward_category_ids' => $categories, 'excluded_product_ids' => [], 'valid_from' => '2026-01-01T00:00:00', 'valid_to' => null];
            return [$rule(5, 'Happy hour tartes', 'PERCENTAGE_DISCOUNT', 20, [], [40], ['excluded_product_ids' => [4]]), $rule(6, 'Croissant à 1 €', 'FIXED_PRICE', 1, [1], []),
                $rule(7, 'Pas encore', 'FIXED_AMOUNT_DISCOUNT', 0.5, [2], [], ['valid_from' => '2099-01-01T00:00:00'])];
        }
        if (str_contains($path, 'products/available')) return [['id' => 1, 'id_category' => 10], ['id' => 2, 'id_category' => 20], ['id' => 3, 'id_category' => 40], ['id' => 4, 'id_category' => 40]];
        parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
        $line = static fn (int $id, float $quantity, float $price, float $discount): array => ['id_product' => $id, 'quantity' => $quantity, 'unit_gross_price' => $price,
            'item_discount_value' => $discount, 'total_gross_value_after_discount' => round($quantity * $price - $discount, 2)];
        $tickets = [
            ['id' => 1, 'products' => [$line(1, 3, 1.5, 1.0), $line(2, 1, 3.0, 0)]],     // two of the three croissants at 1 €
            ['id' => 2, 'products' => [$line(3, 0.5, 20, 2.0), $line(4, 1, 20, 4.0)]],   // half a tart − 20 %; the other one is excluded from the rule
            ['id' => 3, 'products' => [$line(2, 1, 3.0, 0.5)]],                          // its promotion has not started
            ['id' => 4, 'products' => [$line(2, 2, 3.0, 0)]],
            ['id' => 5, 'products' => [$line(1, -1, 1.5, 0.5)]],                         // a return is not a promotion
        ];
        return array_map(fn (array $t): array => ($this->lines ? $t : array_diff_key($t, ['products' => 1])) + ['insert_timestamp' => $q['date'] . ' 10:00:00'], $tickets);
    }
};
$ask = static function (string $view, string $day) use ($api): array {
    http_response_code(200); $api->calls = []; $_GET = ['vue' => $view, 'date' => $day];
    ShopDashboard::open($api, 7, null);
    return ShopDashboard::handle('GET', '/ventes/promotions');
};
$named = static fn (array $d): array => array_column($d['regles'], null, 'nom');

// 1. One day: each discount goes to the promotion that explains it to the cent, the others stay together.
$d = $ask('jour', '2026-11-10'); $R = $named($d);
$check($d['aLire'] === 0 && $d['tickets'] === 3, 'Three tickets carry a discount');
$check($R['Croissant à 1 €']['q'] === 2.0 && $R['Croissant à 1 €']['v'] === 2.0 && $R['Croissant à 1 €']['r'] === 1.0, 'Only the discounted pieces of the line');
$check($R['Happy hour tartes']['q'] === 0.5 && $R['Happy hour tartes']['v'] === 8.0 && $R['Happy hour tartes']['r'] === 2.0, 'A share of a piece, found by its category');
$check($R['Autres remises']['fois'] === 2 && $R['Autres remises']['v'] === 18.5 && $R['Autres remises']['r'] === 4.5 && $R['Autres remises']['id'] === 'x', 'An excluded product and a promotion to come are not named');
$check($d['regles'][2]['id'] === 'x', 'The discounts without a name come last');
$check(abs($d['v'] - 28.5) < 0.001 && abs($d['r'] - 7.5) < 0.001 && $d['q'] === 4.5, 'The totals add up');
$P = (array) $d['produits'];
$check($P[1] === [6 => [2.0, 2.0, 1.0, 1]] && isset($P[4]['x']) && isset($P[2]['x']), 'By product, then by promotion');

// 2. What was read is kept.
$ask('jour', '2026-11-10');
$check(array_filter($api->calls, static fn ($c) => str_contains($c, 'transactions')) === [], 'A past day is read once');

// 3. A month is read in parts, and ends whole.
$left = [];
do { $d = $ask('mois', '2026-11-10'); $left[] = $d['aLire']; $check(count(array_filter($api->calls, static fn ($c) => str_contains($c, 'transactions'))) <= SD\PROMOTION_DAYS_PER_REQUEST, 'A bounded number of days per request'); }
while ($d['aLire'] > 0 && count($left) < 10);
$check(end($left) === 0 && count($left) > 1 && $d['tickets'] === 90 && $d['du'] === '2026-11-01' && $d['au'] === '2026-11-30', 'The whole month');
$check($named($d)['Croissant à 1 €']['v'] === 60.0, 'The days add up');

// 4. Without the promotions, the discounts stay; without the lines or the tickets, the reason is said.
$api->down = ['scheduled-product-discounts'];
$d = $ask('jour', '2026-11-11');
$check(array_column($d['regles'], 'id') === ['x'] && $d['tickets'] === 3, 'The discounts without their names');
$api->down = []; $api->lines = false;
$d = $ask('jour', '2026-10-06');
$check(isset($d['error']) && str_contains($d['error'], 'lignes'), 'Tickets without their lines');
$api->lines = true; $api->down = ['/transactions'];
$d = $ask('jour', '2026-10-07');
$check(isset($d['error']) && http_response_code() === 502, 'No tickets');

echo "PASS: $checks checks\n";
