<?php
declare(strict_types=1);

/** Vendre › Concurrence (services/ShopDashboard/competition.php): the comparison, our photos, a price seen in a shop, the A4. No network; shops and prices are made up. */
namespace App\User\Core {
    final class ApiClient {
        public array $answers = []; public array $writes = []; public array $reads = [];
        public function getMany(array $paths, int $timeout = 25, int $parallel = 4): array { $o = []; foreach ($paths as $k => $p) { $this->reads[] = $p; $d = $this->answers[$p] ?? null; $o[$k] = ['success' => $d !== null, 'code' => $d === null ? 500 : 200, 'data' => $d]; } return $o; }
        public function exchange(string $method, string $path, ?array $body = null, int $timeout = 25): array
        {
            if ($method === 'GET') { $this->reads[] = $path; $d = $this->answers[$path] ?? null; return ['code' => $d === null ? 500 : 200, 'data' => $d]; }
            $this->writes[] = [$method, $path, $body];
            return $this->answers["$method $path"] ?? ['code' => 201, 'data' => ['inserted_id' => 900 + count($this->writes)]];
        }
    }
}

namespace App\User\Services\ShopDashboard {
use App\User\Core\ApiClient;

$root = dirname(__DIR__, 2);
define('ROOT', '/panel'); define('API_BASE_URL', 'https://api.tfbuddy.com/v1');
require $root . '/public/vendor/autoload.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
$api = new ApiClient();
ShopDashboard::open($api, 3, 57);
$checks = 0;
$verifie = static function (string $name, bool $ok, string $detail = '') use (&$checks): void { if (!$ok) { throw new \RuntimeException($name . ($detail !== '' ? " — $detail" : '')); } $checks++; };

$n = 0;
$r = static function (string $produit, float $prix, int $c = 1, array $x = []) use (&$n): array {
    return $x + ['id' => ++$n, 'observation' => 9, 'concurrentId' => $c, 'concurrent' => 'Enseigne ' . $c, 'type' => 'bakery', 'produit' => $produit, 'monProduit' => null, 'prix' => $prix, 'promo' => null, 'unite' => 'piece', 'taille' => null, 'vuLe' => '2026-12-01'];
};
$p = static fn (int $id, string $nom, string $cat, float $prix) => ['id' => $id, 'nom' => $nom, 'cat' => $cat, 'prixTtc' => $prix];
$une = static function (array $P, array $R, int $id = 1): ?array { foreach (ccrLignes($P, $R, [1 => 'Ville'], [], '2026-12-29') as $x) { if ($x['id'] === $id) { return $x; } } return null; };

// Les rayons
foreach (['Sandwiches garnis' => 'sandwiches', 'Plateau Sandwich' => 'sandwiches', 'Wrapps' => 'sandwiches', 'Salades féculentes' => 'salades', 'Plat Prepare - Chaud' => 'plats', 'Quiches' => 'plats', 'Tartes – Ø 28 cm' => 'patisserie',
    'Pâtisserie individuelle' => 'patisserie', 'Petite Boulangerie' => 'boulangerie', 'Viennoiserie Ind.' => 'boulangerie', 'Boissons froides' => 'autres'] as $c => $g) { $verifie("$c → $g", ccrGroupe($c) === $g, ccrGroupe($c)); }

// Le rapprochement
$ital = [$p(1, 'Italien', 'Sandwiches garnis', 6), $p(2, 'Salade Italienne', 'Salades', 12), $p(3, 'Tartare à l’Italienne', 'Sandwiches garnis', 6)];
$R = [$r('Italien', 5), $r('Salade italienne', 10, 2), $r('Tartare à l’italienne', 5.5, 3)];
$verifie('« Italien » ne prend ni la salade italienne ni le tartare à l’italienne', array_column($une($ital, $R)['prixVus'], 'prix') === [5.0]);
$verifie('chacun les siens', array_column($une($ital, $R, 2)['prixVus'], 'prix') === [10.0] && array_column($une($ital, $R, 3)['prixVus'], 'prix') === [5.5]);
$verifie('un prix rattaché ne compte que pour son produit', $une([$p(1, 'Club', 'Sandwiches garnis', 6), $p(2, 'Thon', 'Sandwiches garnis', 6)], [$r('Club', 5, 1, ['monProduit' => 2])]) === null);
$verifie('un prix rattaché à un produit que le magasin n’a pas se retrouve par son nom', $une([$p(1, 'Club', 'Sandwiches garnis', 6)], [$r('Club', 5, 1, ['monProduit' => 99])])['milieu'] === 5.0);
$abr = [$p(1, 'Abricot', 'Tartes', 12), $p(2, 'Abricot', 'Tartes – Ø 28 cm', 20)];
$verifie('deux produits au même nom : le nom ne suffit pas', $une($abr, [$r('Tarte abricot', 11)]) === null);
$verifie('… le rattachement, oui', $une($abr, [$r('Tarte abricot', 11, 1, ['monProduit' => 2])], 2)['milieu'] === 11.0);
$verifie('« 1/2 - Quiches » ne reprend pas toutes les quiches', $une([$p(1, '1/2 - Quiches', 'Quiches', 8)], [$r('Quiche lorraine', 9)]) === null);
$verifie('« Croissant » (règle) : pas le croissant jambon', count($une([$p(1, 'Croissant', 'Viennoiserie Ind.', 1.3)], [$r('Croissant beurre', 1.2), $r('Croissant jambon', 2.9, 2)])['prixVus']) === 1);
$verifie('cougnou et galette : pas de ligne', ccrLignes([$p(1, 'Cougnou - Sucre', 'Cougnou', 3), $p(2, 'Galette Frangipane', 'Galettes', 15)], [$r('Cougnou sucre', 3, 1, ['monProduit' => 1])], [], [], '2026-12-29') === []);

// Le milieu, le rang
$C = [$p(1, 'Club', 'Sandwiches garnis', 5.5)];
$x = $une($C, [$r('Club', 5), $r('Club', 6, 2), $r('Club', 7, 3, ['promo' => 5.2]), $r('Club', 1, 4, ['type' => 'market']), $r('Club', 1, 5, ['concurrent' => 'Delhaize'])]);
$verifie('médiane, promo comprise, sans les supermarchés', $x['milieu'] === 5.2 && $x['sur'] === 4 && $x['min'] === 5.0 && $x['chez'] === 'Enseigne 1', json_encode($x));
$verifie('rang 3 / 4 et écart + 5,8 %', $x['rang'] === 3 && $x['ecart'] === 5.8, json_encode([$x['rang'], $x['ecart']]));
$x = $une($C, [$r('Club', 5), $r('Club', 4, 1, ['vuLe' => '2026-10-01']), $r('Club petit', 3), $r('Club', 2, 2, ['vuLe' => '2023-06-01'])]);
$verifie('un prix par enseigne, le dernier ; « petit » et plus de 3 ans : montrés, pas comptés', $x['milieu'] === 5.0 && $x['sur'] === 2 && array_map(static fn ($v) => [$v['prix'], $v['compte']], $x['prixVus']) === [[2.0, false], [3.0, false], [5.0, true]], json_encode($x['prixVus']));
$x = $une($C, [$r('Club', 2, 2, ['vuLe' => '2023-06-01'])]);
$verifie('que des vieux prix : une ligne sans milieu ni rang', $x['milieu'] === null && $x['rang'] === null && $x['ecart'] === null);
$verifie('un produit sans prix : pas de ligne', $une($C, [$r('Thon', 5)]) === null);

// L’A4
$L = ccrLignes([$p(1, 'Club <b>', 'Sandwiches garnis', 6), $p(2, 'Thon', 'Sandwiches garnis', 5), $p(3, 'Poke saumon', 'Salades', 12)], [$r('Club', 5, 1, ['monProduit' => 1]), $r('Thon', 5, 1), $r('Poke saumon', 13, 1)], [], [], '2026-12-29');
$h = ccrDocCorps($L, [2 => 50, 1 => 10], '');
$verifie('le plus vendu d’abord, les rayons dans l’ordre, le nom échappé', strpos($h, 'Thon') < strpos($h, 'Club &lt;b&gt;') && strpos($h, 'Sandwiches') < strpos($h, 'Salades') && !str_contains($h, '<b>'));
$verifie('l’écart en couleur au-delà de 5 %', str_contains($h, 'c-att">+ 20 %') && str_contains($h, 'c-ok">− 8 %'), $h);
$verifie('un seul rayon', !str_contains(ccrDocCorps($L, [], 'salades'), 'Thon'));


// Read from TF Buddy
$day = cnqAujourdhui();
$list = '/shops/3/benchmarks/competitors?include=observations'; $products = '/shops/3/products/available';
$obs = static fn (int $i): string => '/shops/3/benchmarks/observations/' . $i . '?include=items';
$api->answers = [
    $list => ['data' => [['id' => 71, 'id_shop' => 3, 'name' => 'Enseigne A', 'type' => 'bakery', 'city' => 'Ville', 'observations' => [['id' => 9, 'observed_at' => $day . ' 10:00:00'], ['id' => 8, 'observed_at' => '2026-01-02']]],
        ['id' => 72, 'id_shop' => 3, 'name' => 'Enseigne B', 'type' => 'market', 'observations' => [['id' => 10, 'observed_at' => $day]]], ['id' => 90, 'id_shop' => 4, 'name' => 'Enseigne d’un autre magasin', 'observations' => []]]],
    $products => ['data' => [['id' => 1, 'name' => 'Club', 'category_name' => 'Sandwiches garnis', 'portion_price_gross' => '5.50', 'portion_price' => '5.19', 'single_weight' => 350, 'id_recipe' => 11],
        ['id' => 2, 'name' => 'Thon', 'category_name' => 'Sandwiches garnis', 'portion_price_gross' => '5.00', 'id_recipe' => 12], ['id' => 3, 'name' => 'Poke', 'category_name' => 'Salades', 'portion_price_gross' => '11.00', 'id_recipe' => 13]]],
    $obs(9) => ['data' => ['id' => 9, 'items' => [['id' => 1, 'name_raw' => 'Club [280 g]', 'price' => '5.00', 'unit_type' => 'piece', 'unit_size' => 1, 'my_product_id' => 1], ['id' => 2, 'name_raw' => 'Club poulet', 'price' => '6.00', 'my_product_id' => 2]]]],
    $obs(8) => ['data' => ['id' => 8, 'items' => [['id' => 3, 'name_raw' => 'Club', 'price' => '4.00', 'my_product_id' => 1]]]],
    $obs(10) => ['data' => ['id' => 10, 'items' => [['id' => 4, 'name_raw' => 'Club', 'price' => '2.00', 'my_product_id' => 1]]]],
];
$get = static function (string $path, array $q = []): array { $_GET = $q + ['shop' => '3']; http_response_code(200); return cnqRoute('GET', '/dashboard/concurrents' . $path); };
$e = $get('/comparatif'); $club = array_values(array_filter($e['comparatif'], static fn ($x) => $x['id'] === 1))[0] ?? null;
$verifie('the last price of each shop, without the supermarkets', $club !== null && $club['milieu'] === 5.0 && $club['rang'] === 2 && $club['sur'] === 2, json_encode($club));
$verifie('the weight written in the name', ($club['prixVus'][0]['poids'] ?? '') === '280 g' && $club['poids'] === '350 g', json_encode($club));
$verifie('the competitors of this shop only, and no supermarket among the neighbouring names', array_column($e['concurrents'], 'id') === [71, 72] && !in_array(4, array_column($e['releves'], 'id'), true) && $e['nonLus'] === 0 && !isset($e['ventes']));
$kept = $api->answers[$obs(8)]; unset($api->answers[$obs(8)]);
$verifie('a record that does not answer is counted', $get('/comparatif')['nonLus'] === 1);
$verifie('… and the A4 is refused', ($get('/document')['ok'] ?? null) === false && http_response_code() === 502);
$api->answers[$obs(8)] = $kept;
$verifie('an unknown shelf is refused', ($get('/document', ['groupe' => 'x'])['ok'] ?? null) === false && http_response_code() === 400);
$keptList = $api->answers[$list]; unset($api->answers[$list]);
$e = $get('/comparatif'); $verifie('without the competitors, an error and never an empty list', ($e['error'] ?? '') !== '' && !isset($e['comparatif']) && http_response_code() >= 400, json_encode($e));
$api->answers[$list] = $keptList;

// Our photos
$api->answers['/recipes/11'] = ['data' => ['id' => 11, 'id_product' => 1, 'main_photo_path' => 'https://api.tfbuddy.com/p/club.jpg']];
$api->answers['/recipes/12'] = ['data' => ['id' => 12, 'id_product' => 99, 'main_photo_path' => 'https://api.tfbuddy.com/p/x.jpg']];
$api->answers['/recipes/13'] = ['data' => ['id' => 13, 'id_product' => 3, 'main_photo_path' => 'http://127.0.0.1/x.jpg']];
$e = $get('/photos', ['produits' => '1,2,3,x,777']);
$verifie('from the host of TF Buddy, and never the photo of another product', (array) $e['photos'] === ['1' => 'https://api.tfbuddy.com/p/club.jpg'], json_encode($e));
$verifie('none asked, none read', json_encode($get('/photos')) === '{"ok":true,"photos":{}}');

// The photos of the competitors' products
$store = sys_get_temp_dir() . '/competitor-photos-' . bin2hex(random_bytes(4)); putenv('PANEL_PHOTO_FOLDER=' . $store);
$png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
$gif = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
$photo = static function (array $b, string $path = 'photo'): array { ShopDashboard::$body = $b; http_response_code(200); return cnqRoute('POST', '/dashboard/concurrents/' . $path); };
$one = ['produit' => 1, 'concurrent' => 71, 'data' => $png];
try {
    $verifie('no folder on the server: said, and no « + »', $get('/photos-vues') === ['ok' => true, 'depot' => false, 'photos' => []] && $photo($one)['ok'] === false && http_response_code() === 503 && !is_dir($store));
    mkdir($store, 0700);
    foreach (['no picture' => ['data' => ''], 'another type' => ['data' => 'data:image/png;base64,' . $gif], 'a type said wrong' => ['data' => 'data:image/gif;base64,' . $gif], 'not base64' => ['data' => 'data:image/png;base64,***'],
        'a path' => ['produit' => '../1'], 'no competitor' => ['concurrent' => 0], 'the competitor of another shop' => ['concurrent' => 90]] as $what => $x) {
        $verifie("photo refused: $what", $photo($x + $one)['ok'] === false && http_response_code() >= 400 && glob("$store/*/*") === []);
    }
    $e = $photo($one);
    $verifie('one photo per product and competitor', $e['depot'] === true && count($e['photos']) === 1 && $e['photos'][0]['produit'] === 1 && $e['photos'][0]['concurrent'] === 71 && glob("$store/3/*") === ["$store/3/1-71.png"], json_encode($e));
    rename("$store/3/1-71.png", "$store/3/1-71.webp"); $photo($one);
    $verifie('a new one takes its place', glob("$store/3/*") === ["$store/3/1-71.png"]);
    $verifie('it is served with its type', cphFile(3, ['produit' => '1', 'concurrent' => '71']) === ["$store/3/1-71.png", 'image/png']);
    $verifie('never to another shop, nor another file', cphFile(4, ['produit' => '1', 'concurrent' => '71']) === null && cphFile(3, ['produit' => '../3/1', 'concurrent' => '71']) === null && $get('/photo', ['produit' => '2', 'concurrent' => '71'])['ok'] === false && http_response_code() === 404);
    $verifie('taken away', $photo($one, 'photo-retirer')['photos'] === [] && glob("$store/3/*") === []);
    exec('PANEL_WEB_UID=' . getmyuid() . ' bash -s -- ' . escapeshellarg($store) . ' < ' . escapeshellarg($root . '/scripts/photo-folder.sh') . ' 2>&1', $said, $code);
    $verifie('the deployment makes the folder', $code === 0 && is_dir("$store/storage/competitor-photos") && str_contains(implode($said), 'is ready'), implode("\n", $said));
} finally { exec('rm -rf ' . escapeshellarg($store)); putenv('PANEL_PHOTO_FOLDER'); }

// A price seen in a shop
$post = static function (array $b) use ($api): array { $api->writes = []; ShopDashboard::$body = $b; http_response_code(200); return cnqRoute('POST', '/dashboard/concurrents/prix-vu'); };
$ok = ['shop' => 3, 'concurrent' => 71, 'produit' => 1, 'nom' => 'Club', 'prix' => '5,20'];
foreach (['no price' => ['prix' => ''], 'price 0' => ['prix' => '0'], 'promo above' => ['promo' => '6'], 'size' => ['taille' => 'x'], 'quality' => ['qualite' => '11'], 'product' => ['produit' => 'x'],
    'no competitor' => ['concurrent' => null], 'postcode' => ['concurrent' => null, 'nouveau' => ['nom' => 'Neuve', 'cp' => '12']]] as $what => $x) {
    $e = $post($x + $ok); $verifie("refused before any write: $what", $e['ok'] === false && $api->writes === [], json_encode($e));
}
$e = $post(['concurrent' => 90] + $ok); $verifie('the competitor of another shop: 404', http_response_code() === 404 && $api->writes === []);
$e = $post(['taille' => '280', 'unite' => 'g', 'promo' => '4,90'] + $ok);
$verifie('a record of the day, then the price', $e['ok'] === true && count($api->writes) === 2 && $api->writes[0][1] === '/shops/3/benchmarks/competitors/71/observations' && $api->writes[0][2]['observed_at'] === $day, json_encode($api->writes));
$i = $api->writes[1][2];
$verifie('grams in kilos, the comma, the promotion, the product', $i['unit_type'] === 'kg' && $i['unit_size'] === 0.28 && $i['price'] === 5.2 && $i['promo_price'] === 4.9 && $i['is_promo'] === true && $i['my_product_id'] === 1, json_encode($i));
$post(['taille' => '28', 'unite' => 'cm'] + $ok); $verifie('a diameter stays in the name', $api->writes[1][2]['name_raw'] === 'Club [28 cm]' && $api->writes[1][2]['unit_type'] === 'piece');
$post(['concurrent' => null, 'nouveau' => ['nom' => 'Neuve', 'type' => 'bakery', 'cp' => '1300']] + $ok);
$verifie('a new competitor first', count($api->writes) === 3 && $api->writes[0][2]['name'] === 'Neuve' && str_contains($api->writes[0][2]['notes'], '[cp:1300]') && str_contains($api->writes[1][1], '/901/'), json_encode($api->writes));
$api->answers['POST /shops/3/benchmarks/competitors/71/observations'] = ['code' => 0, 'data' => null];
$e = $post($ok); $verifie('no answer: uncertain, nothing sent again', !empty($e['incertain']) && count($api->writes) === 1);

echo "Panel competition: $checks checks OK\n";
}
