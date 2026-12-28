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
    public ?array $photos = null;
    public function __construct() {}
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        if ($method === 'GET' && $endpoint === '/shops/3/clients/10') return ['code' => 200, 'data' => ['client' => ['id' => 10, 'is_b2b' => 1, 'company_name' => 'AGC', 'tax_number' => 'BE0413638187',
            'street' => 'Avenue Monnet', 'street_number' => '4', 'zip' => '1348', 'city' => 'Louvain-la-Neuve', 'password' => 'x', 'comment' => 'private'], 'profile' => []]];
        if ($method === 'GET' && $endpoint === '/panel/shops/3/webshop-products') return $this->photos === null ? ['code' => 502, 'data' => null] : ['code' => 200, 'data' => ['success' => true, 'data' => ['products' => $this->photos]]];
        if ($method === 'GET') return ['code' => 404, 'data' => null];
        $this->writes[] = [$method, $endpoint, $body];
        return ['code' => $this->refused[(int) basename($endpoint)] ?? 200, 'data' => []];
    }
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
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
$check(SD\ep_offer_clients(3)['client'] === ['id' => 10, 'b2b' => true, 'nom' => 'AGC', 'tva' => 'BE0413638187', 'rue' => 'Avenue Monnet 4', 'cp' => '1348', 'ville' => 'Louvain-la-Neuve', 'tel' => '', 'email' => ''], 'The client');
$_GET = ['id' => '11'];
$check(isset(SD\ep_offer_clients(3)['error']) && http_response_code() === 404, 'Not a client of this shop');

// 5. The photos of the products: secure addresses only, and none rather than an error.
$photos = static fn (): string => json_encode(SD\ep_offer_photos(3)['photos'], JSON_UNESCAPED_SLASHES);
$check($photos() === '{}', 'Unreadable: no photo');
$api->photos = [['id_product' => 1, 'webshop_image' => ['url' => 'https://img.test/a.webp']], ['id_product' => 2, 'webshop_image' => 'https://img.test/b.webp'], ['id_product' => 3, 'webshop_image' => 'javascript:alert(1)'],
    ['id_product' => 4, 'webshop_image' => null], ['id_product' => 5, 'webshop_image' => 'https://img.test/"onerror="x']];
$check($photos() === '{"1":"https://img.test/a.webp","2":"https://img.test/b.webp"}', 'The photos: ' . $photos());

echo "OffersArchiveTest: $checks PASS\n";
