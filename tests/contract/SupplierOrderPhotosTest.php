<?php
/** The need of a supplier carries the photo of each material, for the tiles of the new order. */
require dirname(__DIR__, 2) . '/services/ShopDashboard/purchases.php';
use function App\User\Services\ShopDashboard\achBesoin;
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$photo = static fn ($url) => achBesoin([['id_material' => 1, 'material_name' => 'Farine', 'qty_to_order' => 6, 'pack' => ['pack_size' => 6, 'price_net' => 9.5], 'photo_url' => $url]])[0]['photo'];
$check($photo('https://cdn.example.test/farine.webp') === 'https://cdn.example.test/farine.webp', 'The photo of TF Buddy is kept');
foreach ([null, '', [], 'javascript:alert(1)', 'http://cdn.example.test/a.webp', 'https://x.test/a" onerror="b'] as $bad) $check($photo($bad) === null, 'Anything but an https address is left out');
$check(achBesoin([['id_material' => 1]])[0]['photo'] === null, 'No photo in the answer');
echo "PASS: supplier order photos, $checks checks.\n";
