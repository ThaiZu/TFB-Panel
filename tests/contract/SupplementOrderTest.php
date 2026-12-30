<?php
/** The complementary orders of a supplier: each article keeps a name and a quantity, whichever field TF Buddy fills. Fictitious order. */
$root = dirname(__DIR__, 2);
define('ROOT', '/panel');
require $root . '/public/vendor/autoload.php';
foreach (['gateway', 'common', 'purchases'] as $module) require_once $root . "/services/ShopDashboard/$module.php";
use function App\User\Services\ShopDashboard\achComplement;
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$order = static fn (array $product): array => achComplement(['id' => 1, 'reference' => 'SUPP-1', 'supplier_name' => 'Test', 'status' => 'NEW', 'products' => [$product]]);

$line = $order(['name' => 'Beurre', 'sku' => 'B1', 'quantity' => 2, 'pack_quantity' => 9, 'pack_price_net' => '1.50'])['lignes'][0];
$check($line === ['nom' => 'Beurre', 'sku' => 'B1', 'qte' => 2.0], 'The own fields of the line come first');
$other = $order(['name' => '', 'material_name' => 'Farine T65', 'supplier_sku' => 'F65', 'pack_quantity' => 4, 'pack_price_net' => '12.50']);
$check($other['lignes'][0] === ['nom' => 'Farine T65', 'sku' => 'F65', 'qte' => 4.0], 'The names used by the other orders');
$check($other['valeur'] === 50.0, 'The value does not change');
$check($order(['pack_quantity' => 1])['lignes'][0] === ['nom' => '', 'sku' => '', 'qte' => 1.0], 'Without a name nothing is invented');
echo "Complementary orders: $checks checks\n";
