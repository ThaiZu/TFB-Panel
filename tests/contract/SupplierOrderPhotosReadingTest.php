<?php
declare(strict_types=1);

/** GET /dashboard/achats/photos: the recipes are read lot after lot, once, and only when asked. No network; everything is made up. */
namespace App\User\Core {
    final class ApiClient {
        public array $answers = []; public array $reads = [];
        public function getMany(array $paths, int $timeout = 25, int $parallel = 4): array { $o = []; foreach ($paths as $k => $p) { $this->reads[] = $p; $d = $this->answers[$p] ?? null; $o[$k] = ['success' => $d !== null, 'code' => $d === null ? 500 : 200, 'data' => $d]; } return $o; }
    }
}

namespace App\User\Services\ShopDashboard {
use App\User\Core\ApiClient;

$temporary = sys_get_temp_dir() . '/photos-' . bin2hex(random_bytes(6));
define('API_BASE_URL', 'https://' . basename($temporary) . '.test/v1');   // its own readings
$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
$api = new ApiClient();
ShopDashboard::open($api, 3, 57);
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) { throw new \RuntimeException($message); } $checks++; };
$ask = static function (bool $recipes = false) use ($api): array { $api->reads = []; $_GET['recettes'] = $recipes ? '1' : ''; return json_decode(json_encode(ep_achats_photos(3)), true); };

http_response_code(200);
$check(isset($ask()['error']) && http_response_code() === 502, 'Unreadable: said so');
$url = static fn (int $n): string => "https://pub-0.r2.dev/webshop/products/$n/a.webp";
$N = range(1, 30);
$api->answers = [
    '/shops/3/materials' => ['data' => array_map(static fn ($i) => ['id' => $i, 'name' => "Matière $i", 'unit_name' => 'pcs', 'material_type' => 'RAW'], $N)],
    '/shops/3/recipes' => ['data' => array_map(static fn ($i) => ['id' => 100 + $i, 'name' => "R $i"], $N)],
    '/shops/3/products/available?include=webshop' => ['data' => array_map(static fn ($i) => ['id' => 500 + $i, 'name' => 'Gâteau', 'id_recipe' => 100 + $i, 'webshop_image' => ['url' => $url($i)]], $N)],
];
foreach ($N as $i) { if ($i !== 2) { $api->answers['/shops/3/recipes/' . (100 + $i) . '/cost'] = ['data' => ['id' => 100 + $i, 'elements' => [['type' => 'ingredient', 'name' => "Matière $i", 'calculated_req_price_net' => 2]]]]; } }
$d = $ask();
$check($d === ['ok' => true, 'photos' => [], 'reste' => 30] && count($api->reads) === 3, 'First what the names give, without the recipes');
$d = $ask(true);
$check($d['reste'] === 6 && count($d['photos']) === 23 && $d['photos'][1] === $url(1) && !isset($d['photos'][2]) && count($api->reads) === 24, 'A first lot; a recipe that does not answer gives none');
$d = $ask(true);
$check($d['reste'] === 0 && count($d['photos']) === 29 && $d['photos'][30] === $url(30) && count($api->reads) === 6, 'Then what is left');
$check(count($ask(true)['photos']) === 29 && $api->reads === [] && $ask()['reste'] === 0, 'Nothing is read again, the missed one included');
echo "PASS: supplier order photos, reading, $checks checks.\n";
}
