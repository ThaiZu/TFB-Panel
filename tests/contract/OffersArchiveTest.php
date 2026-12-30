<?php
declare(strict_types=1);

/** Offers: several archived together, and the client read for the form (services/ShopDashboard/offers.php, offers_data.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://offers-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

$api = new class extends ApiClient {
    public array $offers = [];
    public array $writes = [];
    public array $refused = [];
    public array $records = [];
    public array $reads = [];
    public array $codes = [];
    public array $languages = [];
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if ($method === 'GET' && $endpoint === '/shops/3/clients/10') return ['code' => 200, 'data' => ['client' => ['id' => 10, 'is_b2b' => 1, 'company_name' => 'AGC', 'tax_number' => 'BE0413638187',
            'street' => 'Avenue Monnet', 'street_number' => '4', 'zip' => '1348', 'city' => 'Louvain-la-Neuve', 'password' => 'x', 'comment' => 'private'], 'profile' => []]];
        if ($method === 'GET' && isset($this->records[$endpoint])) return ['code' => 200, 'data' => $this->records[$endpoint]];
        if ($method === 'GET') return ['code' => 404, 'data' => null];
        $this->writes[] = [$method, $endpoint, $body];
        if ($language !== null) $this->languages[] = $language;
        return ['code' => $this->refused[(int) basename($endpoint)] ?? 200, 'data' => []];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->reads[] = $path;
            foreach ($this->codes as $piece => $code) { if (str_contains($path, (string) $piece)) return ['success' => false, 'code' => (int) $code, 'data' => null]; }
            if (isset($this->records[$path])) return ['success' => true, 'code' => 200, 'data' => $this->records[$path]];
            if (!str_starts_with($path, '/offers/')) return ['success' => false, 'code' => 404, 'data' => null];
            $offer = $this->offers[(int) basename((string) parse_url($path, PHP_URL_PATH))] ?? null;
            return ['success' => $offer !== null, 'code' => $offer !== null ? 200 : 404, 'data' => $offer];
        }, $endpoints);
    }
};
$offer = static fn (int $id, int $shop = 3, int $status = 0): array => ['id' => $id, 'id_shop' => $shop, 'status' => $status, 'active' => 1, 'products' => []];
$api->offers = [1 => $offer(1), 2 => ['data' => $offer(2)], 3 => $offer(3, 4), 4 => $offer(4, 3, 1), 5 => $offer(5)];
ShopDashboard::open($api, 3, 7);

// 1. Only the offers of the shop that are still open; the others keep their reason, and nothing is written for them.
$api->refused = [5 => 422];
http_response_code(200);
$r = SD\ocPlusieurs(3, [1, 2, '2', 3, 4, 5, 6], 'archiver');
$check($r['faites'] === [1, 2], 'Archived: ' . json_encode($r));
$check(array_column($r['refus'], 'id') === [3, 4, 5, 6] && !in_array('', array_column($r['refus'], 'motif'), true), 'Each refusal has its reason');
$check($api->writes === [['PATCH', '/offers/1', ['active' => 0]], ['PATCH', '/offers/2', ['active' => 0]], ['PATCH', '/offers/5', ['active' => 0]]], 'Nothing is written for another shop, a converted or an unreadable offer');

// 2. And back.
$api->writes = [];
$check(SD\ocPlusieurs(3, [1], 'reactiver')['faites'] === [1] && $api->writes === [['PATCH', '/offers/1', ['active' => 1]]], 'Put back');

// 3. Ten at most, and at least one.
$api->writes = [];
foreach ([[], range(1, 11), ['x', -1, [1]]] as $ids) {
    http_response_code(200);
    $check(isset(SD\ocPlusieurs(3, $ids, 'archiver')['error']) && http_response_code() === 400 && $api->writes === [], 'Refused: ' . json_encode($ids));
}

// 4. The client of the form, with its VAT number and address, and nothing of the rest of the record.
http_response_code(200);
$_GET = ['id' => '10'];
$check(SD\ep_offer_clients(3)['client'] === ['id' => 10, 'b2b' => true, 'nom' => 'AGC', 'tva' => 'BE0413638187', 'rue' => 'Avenue Monnet 4', 'cp' => '1348', 'ville' => 'Louvain-la-Neuve', 'tel' => '', 'email' => '', 'langue' => ''], 'The client');
$_GET = ['id' => '11'];
$check(isset(SD\ep_offer_clients(3)['error']) && http_response_code() === 404, 'Not a client of this shop');

// 5. The photo of a product is that of the webshop, at a safe address; never that of its recipe.
$row = static fn (int $id, mixed $image): array => ['id' => $id, 'name' => 'P' . $id, 'is_active' => 1, 'portion_price_gross' => 2, 'id_recipe' => 70 + $id, 'webshop_image' => $image];
$api->reads = [];
$api->records = ['/shops/3/products/available?include=webshop' => [$row(1, ['url' => 'https://img.test/a.webp']), $row(2, null), $row(3, ['url' => 'https://img.test/"onerror="x']), $row(4, ['url' => 'http://img.test/b.webp']), $row(5, 'x')]];
$check(array_column(SD\ep_offer_products(3)['produits'], 'photo', 'id') === [1 => 'https://img.test/a.webp', 2 => null, 3 => null, 4 => null, 5 => null], 'The photo of the webshop');

// 5b. The photos TF Buddy keeps at Cloudflare come with a signed address; another store, or another folder there, is refused.
$store = 'https://' . str_repeat('0a', 16) . '.r2.cloudflarestorage.com/tfbuddy-production/recipes/72/shop_photo/x.webp?X-Amz-Expires=3600&X-Amz-Signature=ab%2Fc';
$check(SD\pdtPhotoUrl($store) === $store, 'A signed photo');
foreach ([str_replace('tfbuddy-production', 'other', $store), str_replace('0a0a', 'evil', $store), str_replace('.com/', '.com.evil.test/', $store), str_replace('https', 'http', $store), $store . '"x'] as $bad) $check(SD\pdtPhotoUrl($bad) === null, 'Refused: ' . $bad);

// 5c. The promotions and the menus: a menu holds whole products and a price; its content is read apart when the list leaves it out.
$menu = static fn (array $more): array => $more + ['id' => 8, 'name' => 'Menu midi', 'status' => 'ACTIVE', 'activation_mode' => 'AUTOMATIC', 'bundle_promotion' => ['bundle_price' => '6.00'], 'items' => [['id_product' => 2, 'quantity' => 1], ['id_product' => 3, 'quantity' => '2']]];
$list = '/admin/promotions/bundles?id_shop=3&status=ACTIVE&limit=40';
$short = $menu(['id' => 9, 'name' => 'Court']); unset($short['items']);
$api->records = [$list => ['items' => [$menu([]), $short, $menu(['id' => 10, 'activation_mode' => 'VOUCHER_ONLY']), $menu(['id' => 11, 'items' => [['id_product' => 2, 'id_product_portion' => 4, 'quantity' => 1]]]), $menu(['id' => 12, 'valid_to' => '2020-01-01']), $menu(['id' => 13, 'status' => 'DRAFT'])], 'pagination' => []],
    '/admin/promotions/bundles/9' => ['data' => $menu(['id' => 9, 'name' => 'Court'])],
    '/shops/3/scheduled-product-discounts/active' => ['data' => [['id' => 5, 'name' => 'Matin', 'discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 20, 'reward_product_ids' => [], 'reward_category_ids' => [7]]]]];
$deals = SD\ep_offer_deals(3); $content = [['id' => 2, 'qte' => 1.0], ['id' => 3, 'qte' => 2.0]];
$check($deals['menus'] == [['id' => 8, 'nom' => 'Menu midi', 'prix' => 6.0, 'produits' => $content], ['id' => 9, 'nom' => 'Court', 'prix' => 6.0, 'produits' => $content]], 'The menus: ' . json_encode($deals['menus']));
$check(count($deals['promos']) === 1 && $deals['promos'][0]['c'] === [7] && $deals['promos'][0]['valeur'] === 20.0, 'The promotions');
$check($deals['promosLues'] === true && $deals['compo'] === [], 'Read, and no dish asked for');
// A promotion to come is read by the accounts that manage them; one by voucher, or said twice, is not added.
$api->records['/admin/promotions/scheduled-product-discount?id_shop=3&status=ACTIVE&limit=100'] = ['items' => [['id' => 5, 'name' => 'Double', 'discount_value' => 1], ['id' => 6, 'name' => 'Janvier', 'discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 10, 'reward_product_ids' => [2]], ['id' => 7, 'activation_mode' => 'VOUCHER_ONLY', 'discount_value' => 5]]];
$check(array_column(SD\ep_offer_deals(3)['promos'], 'nom') === ['Matin', 'Janvier'], 'The promotions to come');
$api->records = []; $deals = SD\ep_offer_deals(3);
$check($deals['promosLues'] === false, 'Promotions the account may not read are not said to be absent');
$check($deals['menus'] === [] && $deals['promos'] === [], 'Not allowed to read them: none, and no error');

// 5c''. Buy X, get Y: both lists of TF Buddy, the content read apart when a list leaves it out; what an offer cannot hold is left out.
$xy = '/admin/promotions/buy-x-get-y'; $qt = '/admin/promotions/quantity'; $end = '?id_shop=3&status=ACTIVE&limit=40';
$gift = static fn (int $id, array $buy = [], array $give = [], array $more = []): array => $more + ['id' => $id, 'name' => 'Promo ' . $id, 'status' => 'ACTIVE', 'activation_mode' => 'AUTOMATIC', 'is_repeatable' => true,
    'trigger' => $buy + ['quantity' => '2.000', 'quantity_unit' => 'ITEM', 'product_ids' => [1, ['id_product' => 2], ['id_product' => 3, 'id_product_portion' => 9]], 'category_ids' => []], 'reward' => $give + ['quantity' => 1, 'type' => 'FREE', 'value' => null, 'product_ids' => [], 'category_ids' => [7], 'excluded_product_ids' => [4]]];
$api->records = [$xy . $end => ['items' => [$gift(1), ['id' => 2, 'name' => 'Courte', 'status' => 'ACTIVE'], $gift(3, [], [], ['activation_mode' => 'VOUCHER_ONLY']), $gift(4, [], ['delivery_mode' => 'VOUCHER']), $gift(5, ['quantity' => '1.5']), $gift(6, [], [], ['status' => 'DRAFT']), $gift(7, ['product_ids' => [['id_product' => 3, 'id_product_portion' => 9]]]), $gift(8, ['quantity_unit' => 'KG'])]],
    $xy . '/2' => ['data' => $gift(2, [], ['type' => 'PERCENTAGE_DISCOUNT', 'value' => '50.00'], ['is_repeatable' => false, 'name' => 'Courte', 'valid_from' => '2026-12-01 00:00:00'])],
    $qt . $end => ['items' => [['id' => 1, 'name' => '3 pour 2', 'status' => 'ACTIVE', 'quantity_promotion' => ['mechanism_type' => 'BUY_X_GET_Y', 'bundle_quantity' => 3, 'free_quantity' => 1], 'eligible_product_ids' => [5], 'eligible_category_ids' => []],
        ['id' => 2, 'status' => 'ACTIVE', 'quantity_promotion' => ['mechanism_type' => 'FIXED_PRICE', 'bundle_quantity' => 3], 'eligible_product_ids' => [5]],
        // The names TF Buddy uses today: a lot with free units is held, a lot at a fixed price is not.
        ['id' => 3, 'name' => '3 pour 2 (nouveau nom)', 'status' => 'ACTIVE', 'quantity_promotion' => ['mechanism_type' => 'BUY_N_GET_M_FREE', 'bundle_quantity' => 3, 'free_quantity' => 1], 'eligible_product_ids' => [5], 'eligible_category_ids' => []],
        ['id' => 4, 'name' => 'Lot à prix fixe', 'status' => 'ACTIVE', 'quantity_promotion' => ['mechanism_type' => 'BUY_N_FOR_FIXED_PRICE', 'bundle_quantity' => 3, 'fixed_price' => 5], 'eligible_product_ids' => [5]]]]];
$deals = SD\ep_offer_deals(3); $g = array_column($deals['cadeaux'], null, 'id');
$check(array_keys($g) === ['x1', 'x2', 'q1'] && $deals['cadeauxLus'] === true, 'The ones an offer can hold: ' . json_encode(array_keys($g)));
$check(!isset($g['q3']), 'BUY_N_GET_M_FREE is held back until the mechanism is confirmed');
$check($g['x1']['achat'] === ['qte' => 2, 'p' => [1, 2], 'x' => [], 'c' => []] && $g['x1']['cadeau'] == ['qte' => 1, 'p' => [], 'x' => [4], 'c' => [7], 'type' => 'FREE', 'valeur' => 0.0] && $g['x1']['max'] === null, 'Both sides, no portion: ' . json_encode($g['x1']));
$check($g['x2']['cadeau']['valeur'] === 50.0 && $g['x2']['max'] === 1 && $g['x2']['du'] === '2026-12-01', 'Read apart, once only');
$check($g['q1']['achat']['qte'] === 2 && $g['q1']['cadeau']['qte'] === 1 && $g['q1']['cadeau']['p'] === [5], 'Three for two: two bought, one given');
$check(array_column($deals['autres'], 'non', 'nom') === ['Promo 4' => 'bon à utiliser plus tard', 'Promo 5' => 'forme non reconnue', 'Promo 7' => 'sur des portions', 'Promo 8' => 'forme non reconnue', 'Sans nom' => 'prix fixe pour un lot', '3 pour 2 (nouveau nom)' => 'mécanisme à confirmer',
    'Lot à prix fixe' => 'prix fixe pour un lot'], 'The others say why: ' . json_encode($deals['autres']));
// A promotion tied to a product, in each way TF Buddy may say it.
foreach ([[2], [['id' => 2]], [['product_id' => 2]], [['id_product' => 2, 'id_product_portion' => null]], [['id' => 901, 'id_product' => 2]]] as $form) {
    $flat = ['id' => 1, 'name' => 'A', 'status' => 'ACTIVE', 'trigger_quantity' => 2, 'reward_quantity' => 1, 'reward_type' => 'FREE', 'trigger_product_ids' => $form, 'reward_product_ids' => $form];
    $roles = ['id' => 2, 'name' => 'B', 'status' => 'ACTIVE', 'trigger' => ['quantity' => 2], 'reward' => ['quantity' => 1, 'type' => 'FREE'], 'items' => is_array($form[0]) ? [$form[0] + ['role' => 'trigger_and_reward']] : [['id_product' => 2, 'role' => 'trigger'], ['id_product' => 2, 'role' => 'reward']]];
    $api->records = ['/shops/3/scheduled-product-discounts/active' => ['data' => [['id' => 5, 'name' => 'Remise', 'discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 20, 'reward_product_ids' => $form]]], $xy . $end => ['items' => [$flat, $roles]]];
    $deals = SD\ep_offer_deals(3);
    $check($deals['promos'][0]['p'] === [2] && array_map(static fn (array $g): array => [$g['achat']['p'], $g['cadeau']['p']], $deals['cadeaux']) === [[[2], [2]], [[2], [2]]] && $deals['autres'] === [], 'Tied to a product: ' . json_encode([$form, $deals]));
}
// Le bon à utiliser plus tard : TF Buddy l'annonce dans le côté ou à plat, il ne doit jamais compter comme un cadeau immédiat.
foreach ([['reward' => ['quantity' => 1, 'type' => 'FREE', 'delivery_mode' => 'VOUCHER']], ['reward_delivery_mode' => 'VOUCHER']] as $forme) {
    $api->records = [$xy . $end => ['items' => [$forme + ['id' => 9, 'name' => 'Bon', 'status' => 'ACTIVE', 'trigger_quantity' => 2, 'reward_quantity' => 1, 'reward_type' => 'FREE', 'trigger_product_ids' => [2], 'reward_product_ids' => [2]]]]];
    $deals = SD\ep_offer_deals(3);
    $check($deals['cadeaux'] === [] && $deals['autres'] === [['nom' => 'Bon', 'non' => 'bon à utiliser plus tard']], 'Le bon est écarté, dit comme ceci : ' . json_encode([$forme, $deals['autres']]));
}
$api->records = ['/shops/3/scheduled-product-discounts/active' => ['data' => [['id' => 5, 'name' => 'Quart', 'discount_type' => 'PERCENTAGE_DISCOUNT', 'discount_value' => 20, 'reward_product_ids' => [['id_product' => 2, 'id_product_portion' => 9]]]]]];
$deals = SD\ep_offer_deals(3); $check($deals['promos'] === [] && $deals['autres'] === [['nom' => 'Quart', 'non' => 'sur des portions']], 'A portion is not the whole product');
$api->records = []; $check(SD\ep_offer_deals(3)['cadeauxLus'] === false, 'Not allowed: said');

// 5c'. The menus of the webshop, put together by dish; as there, the first step is compulsory when none is.
$shop = random_int(100000, 999999); $slot = static fn (string $label, array $choices, array $more = []): array => $more + ['label' => $label, 'required' => false, 'min_select' => 0, 'max_select' => 1, 'choices' => array_map(static fn (array $c): array => ['product_id' => $c[0], 'delta' => $c[1], 'product_portion_id' => $c[2] ?? null], $choices)];
$set = static fn (float $base, array $more = []): array => $more + ['menu_id' => 5, 'menu_name' => 'Menu Lunch', 'name' => '& Boisson', 'base_total' => $base, 'base_portion_id' => null, 'slots' => [$slot('Une boisson ?', [[3, 1.9], [4, 1.9, 8]]), $slot('& Dessert ?', [[5, 1.9]])]];
$at = static fn (int $id): string => '/webshop/shops/' . $shop . '/products/' . $id . '/menus?lang_code=fr';
$api->records = [$at(1) => [$set(8.1)], $at(2) => ['data' => [$set(14.5)]], $at(6) => [], $at(7) => [$set(9, ['base_portion_id' => 2])], $at(8) => [$set(9, ['slots' => [$slot('Deux', [[3, 0]], ['min_select' => 2])]])]];
$_GET = ['produits' => '1,2,6,7,8,1,x'];
$check(array_map(static fn (array $m): array => array_diff_key($m, ['id' => 0]), SD\ep_offer_deals($shop)['compo']) == [['nom' => 'Menu Lunch', 'etapes' => [['nom' => 'Une boisson', 'requis' => true, 'choix' => [['id' => 3, 'plus' => 1.9]]], ['nom' => 'Dessert', 'requis' => false, 'choix' => [['id' => 5, 'plus' => 1.9]]]],
    'plats' => [['id' => 1, 'prix' => 8.1], ['id' => 2, 'prix' => 14.5]]]], 'The menus of the webshop');
$_GET = [];

// 5c'''. A menu is written product by product, its name before that of each one.
$api->records = [];
[$body, $error] = SD\ocCorps(3, ['nom' => 'Midi', 'lignes' => [['idProduit' => 2, 'nom' => 'Salade', 'menu' => 'Menu Lunch', 'qte' => 2, 'pu' => 12.5, 'remiseValeur' => .07, 'remiseType' => 2], ['idProduit' => 4, 'nom' => 'Bougie', 'qte' => 1, 'pu' => 1]]], true);
$check($error === null && array_column($body['products'], 'product_name') === ['Menu Lunch · P2', 'P4'] && $body['products'][0]['final_total_price'] === 24.86, 'The menu in the names: ' . json_encode([$error, $body]));

// 5c4. Every field the other offer forms of the Panel send is there, whatever the discount: TF Buddy refuses the offer otherwise.
$line = static fn (array $more): array => $more + ['idProduit' => 2, 'nom' => 'Salade', 'qte' => 3, 'pu' => 5];
[$body] = SD\ocCorps(3, ['nom' => 'Midi', 'description' => '', 'conditions' => '', 'jour' => '', 'heure' => '', 'retrait' => true, 'livraison' => [], 'lignes' => [
    $line(['remiseValeur' => null, 'remiseMontant' => 1, 'remiseType' => null]), $line(['idProduit' => 4, 'remiseValeur' => 10, 'remiseType' => 1]), $line(['idProduit' => 5])]], true);
$twig = (string) file_get_contents($root . '/views/client/offer/new.twig');
preg_match('/const data = \{(.*?)products: \[\]/s', $twig, $m); preg_match_all('/^\s+(\w+):/m', $m[1], $keys);
preg_match('/data\.products\.push\(\{(.*?)\}\);/s', $twig, $m); preg_match_all('/^\s+(\w+):/m', $m[1], $lineKeys);
$check(count($keys[1]) > 9 && array_diff($keys[1], array_keys($body)) === [], 'The fields of an offer: ' . json_encode(array_diff($keys[1], array_keys($body))));
foreach ($body['products'] as $p) $check(count($lineKeys[1]) === 8 && array_diff($lineKeys[1], array_keys($p)) === [], 'The fields of a product: ' . json_encode($p));
$check(array_map(static fn (array $p): array => [$p['id_discount_type'], $p['discount_value'], $p['discount_amount'], $p['final_total_price']], $body['products']) === [[2, 0.33, 1.0, 14.0], [1, 10.0, 1.5, 13.5], [1, 0.0, 0.0, 15.0]], 'The discounts: ' . json_encode($body['products']));
// Read again, one euro off three pieces stays one euro.
$read = SD\ocNormaliser(['id' => 1, 'products' => array_map(static fn (array $p): array => ['id_discount_type' => $p['id_discount_type'] === 1 ? 1 : 0] + $p, $body['products'])])['lignes'];
$check(array_map(static fn (array $l): array => [$l['remiseValeur'], $l['remiseMontant'], $l['total']], $read) === [[null, 1.0, 14.0], [10.0, 1.5, 13.5], [0.0, 0.0, 15.0]], 'Read again: ' . json_encode($read));
$check(SD\offerToCheck($body) === ' À vérifier : elle n’a pas de client.' && SD\offerToCheck(['id_client' => 7] + $body) === ''
    && SD\offerToCheck(['id_client' => 7, 'products' => [$body['products'][0], $body['products'][0]]]) === ' À vérifier : « P2 » y est plusieurs fois.', 'What to check when refused');

// 5d. The logo of the shop; none for a shop without one, which keeps that of the network.
require_once $root . '/services/ShopDashboard/ShopDashboardScreen.php';
$check(SD\ShopDashboardScreen::shopLogo(3) === ROOT . '/assets/images/shop-logos/3.png' && SD\ShopDashboardScreen::shopLogo(999) === null, 'The logo of the shop');

// 5e. The logo on the PDF of TF Buddy, which leaves its place empty: added at the end of the file, once, and only to a file read in full.
$pdf = static function (string $resources, string $more = ''): string {
    $draw = '2 0 0 2 0 0 cm 0 0 10 10 re f';
    $parts = [1 => '<< /Type /Pages /Kids [ 3 0 R ] /Count 1 >>', 2 => $resources, 3 => '<< /Type /Page /Parent 1 0 R /Resources 2 0 R /MediaBox [0.000000 0.000000 595.276000 841.890000] /Contents 4 0 R >>',
        4 => '<< /Length ' . strlen($draw) . " >> stream\n$draw\nendstream", 5 => '<< /Type /Catalog /Pages 1 0 R >>'];
    $out = "%PDF-1.7\n"; $table = "0000000000 65535 f \n";
    foreach ($parts as $n => $part) { $table .= sprintf("%010d 00000 n \n", strlen($out)); $out .= "$n 0 obj\n$part\nendobj\n"; }
    return $out . "xref\n0 6\n{$table}trailer\n<< /Size 6 /Root 5 0 R$more >>\nstartxref\n" . strlen($out) . "\n%%EOF\n";
};
foreach (['<< /Font << >> /XObject << >> >>', '<< /Font << >> >>'] as $resources) {
    $plain = $pdf($resources); $with = SD\offerPdfWithLogo($plain, SD\offerLogo(3));
    $check(str_starts_with($with, rtrim($plain)) && substr_count($with, '/OfferLogo') === 2 && str_contains($with, '/Contents [ 7 0 R 4 0 R 8 0 R ]') && str_contains($with, '/Size 9 '), 'The logo is added');
    preg_match_all('~^(\\d+) 1\\n(\\d{10}) 00000 n $~m', $with, $rows, PREG_SET_ORDER);
    $check(count($rows) === 5, 'Its objects');
    foreach ($rows as $row) $check(str_starts_with(substr($with, (int) $row[2]), $row[1] . " 0 obj\n"), 'Object ' . $row[1] . ' where the table says');
    preg_match('~startxref\\n(\\d+)\\n%%EOF\\n$~', $with, $end); $check(str_starts_with(substr($with, (int) $end[1]), "xref\n"), 'The table where the file says');
    $check(SD\offerPdfWithLogo($with, SD\offerLogo(3)) === $with, 'Once');
}
$plain = $pdf('<< >>');
foreach ([$pdf('<< >>', ' /Prev 9'), $pdf('<< >>', ' /Encrypt 9 0 R'), '%PDF-1.7 other', str_replace('/Contents 4 0 R', '/Contents 9', $plain), str_replace("xref\n0 6", "xref\n1 6", $plain)] as $other) $check(SD\offerPdfWithLogo($other, SD\offerLogo(3)) === $other, 'Left as it is');
$check(SD\offerPdfWithLogo($plain, '/none.jpg') === $plain && basename(SD\offerLogo(3)) === '3-print.jpg' && basename(SD\offerLogo(999)) === 'document-logo-print.jpg', 'The logo of the shop, otherwise that of the network');
foreach (glob($root . '/public/assets/images/shop-logos/*[0-9].png') as $file) $check(is_file(substr($file, 0, -4) . '-print.jpg'), 'Every logo of a shop has its print: ' . $file);

// 6. The e-mail: the message shown and the sending are in the language of the client; nothing leaves without an address, a product or a client.
$sale = static fn (array $client, array $more = []): array => $more + ['id' => 7, 'id_shop' => 3, 'status' => 0, 'active' => 1, 'products' => [['id_product' => 1, 'quantity' => 2, 'unit_price' => 5, 'final_total_price' => 10]],
    'client' => $client + ['id' => 10, 'is_b2b' => 1, 'company_name' => 'AGC', 'email' => 'achats@agc.test', 'locale' => 'nl_BE']];
$send = static function (array $offer) use ($api): array { $api->records['/offers/7?include=products,client'] = $offer; $api->writes = $api->languages = []; http_response_code(200); ShopDashboard::$body = ['action' => 'envoyer', 'id' => 7, 'shop' => 3]; return SD\wr_offres_client(); };
$check($send($sale([])) === ['ok' => true, 'id' => 7, 'a' => 'achats@agc.test'] && $api->writes === [['POST', '/offers/7/email', ['id_shop' => 3, 'id_employee' => 7]]] && $api->languages === ['nl'], 'Sent once, in Dutch');
$send($sale(['locale' => null])); $check($api->languages === ['fr'], 'Without a language: French');
foreach ([$sale(['email' => 'none']), $sale([], ['products' => []]), $sale([], ['active' => 0]), ['client' => null] + $sale([]), $sale([], ['id_shop' => 4])] as $k => $bad) {
    $check(isset($send($bad)['error']) && $api->writes === [] && http_response_code() >= 400, 'Not sent: case ' . $k);
}
$api->refused = [0 => 0]; $check(str_contains($send($sale([]))['error'], 'peut-être parti') && count($api->writes) === 1, 'No answer: never said to be sent, nor sent twice');
$api->refused = [0 => 500]; $check(str_contains($send($sale([]))['error'], 'n’a pas envoyé'), 'Refused');
$api->refused = []; $send($sale([])); $_GET = ['id' => '7'];
$api->records['/shops/3/email-templates?type=offer&locale=nl'] = ['id' => 5, 'locale' => 'nl', 'subject' => 'Offerte [[ offer_number ]]', 'body' => '<p>Dag [[client_contact_name]],</p><script>x</script><p>[[ total_ttc ]] €</p>', 'franchisee_additional_body' => null, 'franchisor_additional_body' => null];
$mail = SD\ep_offer_email(3);
$check([$mail['a'], $mail['langue'], $mail['objet'], $mail['message']] === ['achats@agc.test', 'Néerlandais', 'Offerte 7', "Dag AGC,\n\n10,00 €"], 'The message: ' . json_encode($mail, JSON_UNESCAPED_UNICODE));

// Why the promotions could not be read. The account was blamed for every fault, and a shop is refused the lists of
// the administration in the ordinary way, so the blame was often wrong and sent the shop looking in the wrong place.
$api->records = []; $api->codes = ['promotions' => 403, 'scheduled-product-discounts' => 403];
$d = SD\ep_offer_deals(3);
$check($d['promosLues'] === false && $d['promosMotif'] === 'refus', 'Refused everywhere: the right of the account is named');
$check($d['cadeauxLus'] === false && $d['cadeauxMotif'] === 'refus', 'And named for the gifts too');
$api->codes = ['promotions' => 401, 'scheduled-product-discounts' => 401];
$d = SD\ep_offer_deals(3);
$check($d['promosMotif'] === 'session' && $d['cadeauxMotif'] === 'session', 'A session to open again is named before anything else');
$api->codes = ['promotions' => 0, 'scheduled-product-discounts' => 0];
$d = SD\ep_offer_deals(3);
$check($d['promosMotif'] === 'injoignable' && $d['cadeauxMotif'] === 'injoignable', 'No answer at all is not the fault of the account');
$api->codes = ['promotions' => 500, 'scheduled-product-discounts' => 500];
$check(SD\ep_offer_deals(3)['promosMotif'] === 'injoignable', 'A fault of the server is not the fault of the account either');
// One read of the group is enough for there to be no reason to give.
$api->codes = ['scheduled-product-discounts' => 403];
$api->records = ['/admin/promotions/scheduled-product-discount?id_shop=3&status=ACTIVE&limit=100' => ['items' => []]];
$d = SD\ep_offer_deals(3);
$check($d['promosLues'] === true && $d['promosMotif'] === null, 'What was read gives no reason');
$api->codes = [];

echo "OffersArchiveTest: $checks PASS\n";
