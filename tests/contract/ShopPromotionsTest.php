<?php
declare(strict_types=1);

/**
 * The promotions of a shop in one read: GET /shops/{shop}/promotions (listShopPromotions), the four kinds together,
 * for an account that does not manage them. Where TF Buddy has not got that read, the four administrative lists are
 * used as before (services/ShopDashboard/offers_data.php). No network; everything is made up.
 */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://promos-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $records = [];
    public array $down = [];
    public array $reads = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if ($method !== 'GET') return ['code' => 200, 'data' => []];
        $this->reads[] = $endpoint;
        if (isset($this->down[$endpoint])) return ['code' => $this->down[$endpoint], 'data' => null];
        return isset($this->records[$endpoint]) ? ['code' => 200, 'data' => $this->records[$endpoint]] : ['code' => 404, 'data' => null];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->reads[] = $path;
            if (isset($this->down[$path]) || !isset($this->records[$path])) return ['success' => false, 'code' => $this->down[$path] ?? 404, 'data' => null];
            return ['success' => true, 'code' => 200, 'data' => $this->records[$path]];
        }, $endpoints);
    }
};
ShopDashboard::open($api, 3, 7);
$_GET = [];

$page = static fn (int $n): string => '/shops/3/promotions?status=ACTIVE&activation_mode=AUTOMATIC&page=' . $n . '&limit=100';
$base = static fn (int $id, string $type, array $more = []): array => $more + ['id' => $id, 'promotion_type' => $type, 'name' => $type . ' ' . $id,
    'status' => 'ACTIVE', 'activation_mode' => 'AUTOMATIC', 'priority' => 0, 'is_repeatable' => true];
$discount = static fn (int $id, array $more = []): array => $base($id, 'SCHEDULED_PRODUCT_DISCOUNT', $more + ['discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 20, 'reward_product_ids' => [2], 'reward_category_ids' => []]);
$bundle = static fn (int $id, array $more = []): array => $base($id, 'BUNDLE_PROMOTION', $more + ['bundle_promotion' => ['bundle_price' => '6.00'], 'items' => [['id_product' => 2, 'quantity' => 1], ['id_product' => 3, 'quantity' => 2]]]);
$xy = static fn (int $id, array $more = []): array => $base($id, 'BUY_X_GET_Y', $more + ['trigger' => ['quantity' => 2, 'quantity_unit' => 'ITEM', 'product_ids' => [1], 'category_ids' => []],
    'reward' => ['quantity' => 1, 'type' => 'FREE', 'product_ids' => [1], 'category_ids' => [], 'excluded_product_ids' => []]]);
$qty = static fn (int $id, string $how, array $more = []): array => $base($id, 'QUANTITY_PROMOTION', $more + ['quantity_promotion' => ['mechanism_type' => $how, 'bundle_quantity' => 3, 'free_quantity' => 1], 'eligible_product_ids' => [5], 'eligible_category_ids' => []]);

// 1. One read gives the four kinds; nothing is asked of the administrative lists any more.
$api->records = [$page(1) => ['items' => [$discount(1), $bundle(1), $xy(1), $qty(1, 'BUY_N_GET_M_FREE')], 'pagination' => ['page' => 1, 'limit' => 100, 'total' => 4, 'pages' => 1]]];
$api->reads = [];
$deals = SD\ep_offer_deals(3);
$check($api->reads === [$page(1)], 'One read only: ' . json_encode($api->reads));
$check(array_column($deals['promos'], 'id') === [1] && $deals['promos'][0]['valeur'] === 20.0, 'The scheduled discount');
$check(array_column($deals['menus'], 'id') === [1] && $deals['menus'][0]['prix'] === 6.0, 'The bundle');
$check(array_column($deals['cadeaux'], 'id') === ['x1', 'q1'], 'Both kinds of gift, each with the letter of its kind: ' . json_encode(array_column($deals['cadeaux'], 'id')));
$check($deals['promosLues'] === true && $deals['cadeauxLus'] === true && $deals['completes'] === true && $deals['autres'] === [], 'Read whole, nothing set aside');

// 1'. The number of a promotion belongs to its own kind: four promotions numbered 1 stay four.
$check(count($deals['promos']) + count($deals['menus']) + count($deals['cadeaux']) === 4, 'Four promotions sharing one number');

// 2. « Buy N, get M free »: the name TF Buddy uses. A fixed price for several pieces cannot go in an offer, and says so.
$api->records = [$page(1) => ['items' => [$qty(4, 'BUY_N_GET_M_FREE'), $qty(5, 'BUY_N_FOR_FIXED_PRICE'), $qty(6, 'AUTRE_CHOSE')], 'pagination' => ['pages' => 1]]];
$deals = SD\ep_offer_deals(3);
$g = array_column($deals['cadeaux'], null, 'id');
$check(array_keys($g) === ['q4'] && $g['q4']['achat']['qte'] === 2 && $g['q4']['cadeau']['qte'] === 1 && $g['q4']['cadeau']['p'] === [5], 'Three for two: two bought, one given');
$check(array_column($deals['autres'], 'non', 'nom') === ['QUANTITY_PROMOTION 5' => 'plusieurs pièces à prix fixe', 'QUANTITY_PROMOTION 6' => 'forme non reconnue'], 'The others say why: ' . json_encode($deals['autres'], JSON_UNESCAPED_UNICODE));
// The administrative lists still say BUY_X_GET_Y for the same thing: it keeps working.
$api->records = [$page(1) => ['items' => [$qty(7, 'BUY_X_GET_Y')], 'pagination' => ['pages' => 1]]];
$check(array_column(SD\ep_offer_deals(3)['cadeaux'], 'id') === ['q7'], 'The older name is still read');

// 3. An offer is written in the shop: a promotion kept for the webshop is set aside with its reason, whatever its kind.
$api->records = [$page(1) => ['items' => [$discount(8, ['sales_channel_scope' => 'WEB_SHOP']), $bundle(9, ['sales_channel_scope' => 'WEB_SHOP']),
    $xy(10, ['sales_channel_scope' => 'WEB_SHOP']), $discount(11, ['sales_channel_scope' => 'BOTH']), $discount(12, ['sales_channel_scope' => 'POS'])], 'pagination' => ['pages' => 1]]];
$deals = SD\ep_offer_deals(3);
$check($deals['promos'] !== [] && array_column($deals['promos'], 'id') === [11, 12], 'The shop keeps what it sells: ' . json_encode(array_column($deals['promos'], 'id')));
$check($deals['menus'] === [] && $deals['cadeaux'] === [] && count($deals['autres']) === 3 && array_unique(array_column($deals['autres'], 'non')) === ['réservée au webshop'], 'Set aside: ' . json_encode($deals['autres'], JSON_UNESCAPED_UNICODE));

// 3'. An offer is priced line by line: a promotion owed to the whole receipt is set aside too, whatever its kind.
$api->records = [$page(1) => ['items' => [$discount(13, ['minimum_receipt_gross' => 50]), $bundle(14, ['minimum_receipt_gross' => '50.00']),
    $xy(15, ['minimum_receipt_gross' => 50]), $discount(16, ['minimum_receipt_gross' => 0])], 'pagination' => ['pages' => 1]]];
$deals = SD\ep_offer_deals(3);
$check(array_column($deals['promos'], 'id') === [16] && $deals['menus'] === [] && $deals['cadeaux'] === [], 'Nothing priced on a condition the offer cannot hold');
$check(array_unique(array_column($deals['autres'], 'non')) === ['montant minimum'] && count($deals['autres']) === 3, 'A minimum on the receipt is said: ' . json_encode($deals['autres'], JSON_UNESCAPED_UNICODE));

// 4. Several pages are read; the order is the priority first, then the oldest.
$api->records = [$page(1) => ['items' => [$discount(20, ['priority' => 5]), $discount(21, ['priority' => 10])], 'pagination' => ['pages' => 2]],
    $page(2) => ['items' => [$discount(22, ['priority' => 10]), $discount(23, ['priority' => 1])], 'pagination' => ['pages' => 2]]];
$api->reads = [];
$deals = SD\ep_offer_deals(3);
$check($api->reads === [$page(1), $page(2)], 'The second page is read: ' . json_encode($api->reads));
$check(array_column($deals['promos'], 'id') === [21, 22, 20, 23] && $deals['completes'] === true, 'Priority first, then the oldest: ' . json_encode(array_column($deals['promos'], 'id')));

// 4'. A page that does not answer: what was read is kept, and the list is said to be short rather than priced as whole.
$api->down = [$page(2) => 503];
$deals = SD\ep_offer_deals(3);
$check(array_column($deals['promos'], 'id') === [21, 20] && $deals['completes'] === false, 'A page missing: ' . json_encode($deals));
$api->down = [];

// 5. Without that read, the four administrative lists as before; the list they give is not said to be short.
$end = '?id_shop=3&status=ACTIVE&limit=40';
$api->records = ['/shops/3/scheduled-product-discounts/active' => ['data' => [['id' => 30, 'name' => 'Matin', 'discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 20, 'reward_product_ids' => [2]]]],
    '/admin/promotions/bundles' . $end => ['items' => [$bundle(31)]],
    '/admin/promotions/buy-x-get-y' . $end => ['items' => [$xy(32)]],
    '/admin/promotions/quantity' . $end => ['items' => [$qty(33, 'BUY_N_GET_M_FREE')]]];
$api->reads = [];
$deals = SD\ep_offer_deals(3);
$check(in_array($page(1), $api->reads, true) && in_array('/admin/promotions/bundles' . $end, $api->reads, true), 'The one read is tried first, then the lists: ' . json_encode($api->reads));
$check(array_column($deals['promos'], 'id') === [30] && array_column($deals['menus'], 'id') === [31] && array_column($deals['cadeaux'], 'id') === ['x32', 'q33'], 'The four lists: ' . json_encode($deals));
$check($deals['promosLues'] === true && $deals['cadeauxLus'] === true && $deals['completes'] === true, 'Read, and nothing missing');

// 5'. Nothing readable at all: no error, and the account is told rather than shown an empty shop.
$api->records = [];
$deals = SD\ep_offer_deals(3);
$check($deals['promos'] === [] && $deals['menus'] === [] && $deals['cadeaux'] === [], 'Nothing read: nothing shown');
$check($deals['promosLues'] === false && $deals['cadeauxLus'] === false && $deals['completes'] === true, 'Not allowed to read them is not the same as a short list');

echo "ShopPromotionsTest: $checks PASS\n";
