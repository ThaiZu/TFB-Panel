<?php
/** The need of a supplier carries the photo of each material, for the tiles of the new order. */
require dirname(__DIR__, 2) . '/services/ShopDashboard/purchases.php';
use function App\User\Services\ShopDashboard\{achBesoin, achPhotosWebshop};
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
echo "PASS: supplier order photos, $checks checks.\n";
