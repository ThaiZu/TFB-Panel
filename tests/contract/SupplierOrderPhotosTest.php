<?php
/** The need of a supplier carries the photo of each material, for the tiles of the new order. */
require dirname(__DIR__, 2) . '/services/ShopDashboard/purchases.php';
use function App\User\Services\ShopDashboard\{achBesoin, achPhotosBase, achPhotosPrincipales, achPhotosWebshop, achPrincipale};
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$photo = static fn ($url) => achBesoin([['id_material' => 1, 'material_name' => 'Farine', 'qty_to_order' => 6, 'pack' => ['pack_size' => 6, 'price_net' => 9.5], 'photo_url' => $url]])[0]['photo'];
$check($photo('https://cdn.example.test/farine.webp') === 'https://cdn.example.test/farine.webp', 'The photo of TF Buddy is kept');
foreach ([null, '', [], 'javascript:alert(1)', 'http://cdn.example.test/a.webp', 'https://x.test/a" onerror="b'] as $bad) $check($photo($bad) === null, 'Anything but an https address is left out');
$check(achBesoin([['id_material' => 1]])[0]['photo'] === null, 'No photo in the answer');

// The photo of the webshop: material → recipe → product, and only when the product has the name of the material.
$url = static fn (int $n): string => "https://pub-0.r2.dev/webshop/products/$n/a.webp";
$product = static fn (int $id, string $name, ?string $u = '') => ['id' => $id, 'name' => $name, 'id_recipe' => 100 + $id, 'webshop_image' => $u === null ? null : ['url' => $u ?: $url($id)]];
$found = achPhotosWebshop([
    ['id' => 1, 'name' => 'Buche Chocolat & Praline - 16 cm', 'recipe_names' => 'R bûche, R buffet'],
    ['id' => 2, 'name' => 'Crème pâtissière (Poche)', 'recipe_names' => ['R tarte']],
    ['id' => 3, 'name' => 'Boîte à bûche', 'recipe_names' => 'R bûche'],
    ['id' => 4, 'name' => 'Cookie Avoine Raisins et Noisette (cru)', 'recipe_names' => [['name' => 'R cookie']]],
    ['id' => 5, 'name' => 'Merveilleux (30 pieces)', 'recipe_names' => 'R merveilleux'],
    ['id' => 6, 'name' => 'Duo Chocolat - 180⌀', 'recipe_names' => ''],
    ['id' => 7, 'name' => 'Javanais Ind.', 'recipe_names' => 'R javanais'],
], [['id' => 101, 'name' => 'R bûche'], ['id' => 102, 'name' => 'R tarte'], ['id' => 104, 'name' => 'R cookie'], ['id' => 105, 'name' => 'R merveilleux'], ['id' => 106, 'name' => 'R duo'], ['id' => 107, 'name' => 'R javanais'], ['id' => 108, 'name' => 'R buffet']],
    [$product(1, 'Bûche chocolat praliné'), $product(2, 'Tarte crème pâtissière et fraises'), $product(4, 'Cookies avoine, raisins, noisettes'), $product(5, 'Merveilleux', null), $product(6, 'Duo Chocolat'), $product(7, 'Javanais', 'javascript:1'), $product(8, 'Buffet de bûches')]);
$check(($found[4] ?? null) === $url(4), 'Accents, plurals, packing words do not count');
$check(!isset($found[2]) && !isset($found[3]), 'A filling or a box never gets the photo of the product it goes into');
$check(!isset($found[5]) && !isset($found[7]), 'A product without a proper photo gives none');
$check(!isset($found[6]), 'The same name without a recipe is not a link');
$check(($found[1] ?? null) === $url(1), 'Among the recipes of a material, the product of its name');
// The main ingredient of a recipe: two thirds of its cost, packaging apart.
$in = static fn (string $name, mixed $price, array $more = []): array => $more + ['type' => 'ingredient', 'name' => $name, 'calculated_req_price_net' => $price, 'price_source' => 'LOCAL', 'cost_complete' => true];
$main = static fn (array ...$elements): string => achPrincipale(['elements' => $elements], ['boîte à gâteau' => 1]);
$check($main($in('Royal  Chocolat', 8), $in('Copeaux', 1), $in('Boîte à gâteau', 30), $in('Étui', 9, ['is_part_of_package' => 1])) === 'royal chocolat', 'The packaging does not count, however dear');
$check($main($in('Royal', 5), $in('Crème', 4)) === '', 'Nothing dominates');
$check($main($in('Royal', null, ['price_source' => 'MISSING']), $in('Boîte à gâteau', 1)) === 'royal', 'Alone in the recipe: no price needed');
$check($main($in('Royal', 8), $in('Truffe', 0, ['price_source' => 'MISSING'])) === '' && $main($in('Royal', 8), $in('Truffe', 1, ['cost_complete' => false])) === '', 'A missing price: no share, no photo');
$check($main($in('Royal', 8), $in('Eau', 0)) === 'royal', 'A free ingredient is known');
$sub = ['type' => 'sub-recipe', 'name' => 'Base', 'calculated_req_price_net' => 9, 'elements' => [$in('Royal', 90), $in('Sucre', 10)]];
$check($main($sub, $in('Décor', 1)) === 'royal', 'Through a sub-recipe, whatever the size of its batch');
$check($main(['elements' => []] + $sub, $in('Décor', 1)) === '' && achPrincipale([]) === '', 'A sub-recipe without detail, an empty recipe');

$m = static fn (int $id, string $name, string $unit = 'pcs', string $type = 'RAW'): array => ['id' => $id, 'name' => $name, 'unit_name' => $unit, 'material_type' => $type, 'recipe_names' => $id === 1 ? 'R bûche' : ''];
$base = json_decode(json_encode(achPhotosBase([$m(1, 'Bûche chocolat'), $m(2, 'Royal'), $m(3, 'Farine', 'kg'), $m(4, 'Boîte à gâteau', 'szt.', 'PACKAGING'), $m(5, 'Triangle amande', 'szt.'), $m(6, 'Lait', 'L.')], [['id' => 101, 'name' => 'R bûche']],
    [$product(1, 'Bûche chocolat'), $product(2, 'Entremets trois mousses'), $product(3, 'Pain'), $product(4, 'Grand triangle'), $product(5, 'Croquant'), $product(6, 'Sans photo', null)])), true);
$check(array_keys($base['libres']) === ['royal', 'triangle amande'] && isset($base['emballages']['boîte à gâteau']), 'By the piece only: no packaging, no flour by the kilo, no milk');
$check(array_keys($base['recettes']) === [102, 103, 104, 105], 'Only the recipes whose photo is free are read');
$check(achPhotosPrincipales($base, [102 => 'royal', 103 => 'farine', 104 => 'triangle amande', 105 => 'triangle amande']) === [2 => $url(2), 5 => $url(4)], 'Another name than the product; among several products, the closest name');
$check(achPhotosPrincipales($base, [102 => 'royal', 103 => 'royal']) === [], 'Several products, none close: no photo');
$check(achPhotosPrincipales($base, [102 => '', 103 => 'inconnue']) === [], 'No main ingredient, or not one of the materials');
echo "PASS: supplier order photos, $checks checks.\n";
