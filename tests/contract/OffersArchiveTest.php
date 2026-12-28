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

// 5. The photos: that of the webshop when the product carries it, else that of its recipe; safe addresses only, and none rather than an error.
$photos = static function (string $ids): string { $_GET = ['ids' => $ids]; return json_encode(SD\ep_offer_photos(3)['photos'] ?? null, JSON_UNESCAPED_SLASHES); };
$api->records = ['/shops/3/products/1' => ['data' => ['id' => 1, 'webshop_image' => ['url' => 'https://img.test/a.webp'], 'id_recipe' => 71]], '/shops/3/products/2' => ['id' => 2, 'id_recipe' => 72],
    '/shops/3/products/3' => ['id' => 3, 'webshop_image' => 'https://img.test/"onerror="x', 'id_recipe' => 73], '/shops/3/products/4' => ['id' => 4], '/shops/3/products/5' => ['id' => 9, 'id_recipe' => 72],
    '/recipes/72' => ['data' => ['id' => 72, 'main_photo_path' => '', 'photo_1_path' => 'https://atelier.tfbuddy.com/p/2.jpg']], '/recipes/73' => ['id' => 73, 'main_photo_path' => 'https://evil.test/3.jpg']];
$check($photos('1,2,3,4,5,6,2') === '{"1":"https://img.test/a.webp","2":"https://atelier.tfbuddy.com/p/2.jpg"}', 'The photos: ' . $photos('1,2,3,4,5,6,2'));
$check(!in_array('/recipes/71', $api->reads, true), 'No recipe is read for a product that has its photo');
$check($photos('') === 'null' && $photos(implode(',', range(1, 31))) === 'null' && http_response_code() === 400, 'One product at least, thirty at most');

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

echo "OffersArchiveTest: $checks PASS\n";
