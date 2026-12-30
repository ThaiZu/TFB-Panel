<?php
/** What a supplier changed in an order: an article keeps its name, whichever field TF Buddy fills, and a missing quantity stays missing. Fictitious order. */
$root = dirname(__DIR__, 2);
foreach (['gateway', 'common', 'purchases'] as $module) require_once $root . "/services/ShopDashboard/$module.php";
use function App\User\Services\ShopDashboard\achExecution;
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$read = static fn (array $comparison): array => achExecution(['status' => 'NEW', 'comparison' => $comparison], null, null)['changements'];
$line = static fn (array $item): array => $read(['items' => [$item]])[0];

$check($line(['material_name' => 'Beurre', 'supplier_sku' => 'B1', 'ordered_pack_quantity' => 6, 'final_pack_quantity' => '4', 'difference' => '-2', 'reason' => 'Rupture'])
    === ['nom' => 'Beurre', 'sku' => 'B1', 'final' => 4.0, 'ecart' => -2.0, 'raison' => 'Rupture'], 'The fields read until now');
$check($line(['material_name' => '', 'name' => 'Farine T65', 'sku' => 'F65', 'ordered_quantity' => 5, 'final_quantity' => 3, 'change_reason' => 'Rupture'])
    === ['nom' => 'Farine T65', 'sku' => 'F65', 'final' => 3.0, 'ecart' => -2.0, 'raison' => 'Rupture'], 'The other names of the same fields, and the difference worked out');
foreach (['product', 'product_name', 'label'] as $field) { $check($line([$field => 'Sel'])['nom'] === 'Sel', "The name in $field"); }
$check($line(['name' => 'Sel', 'ordered_pack_quantity' => 5, 'final_pack_quantity' => null, 'difference' => null])
    === ['nom' => 'Sel', 'sku' => '', 'final' => null, 'ecart' => null, 'raison' => ''], 'Before the supplier answers, no quantity and no difference are invented');
$check($line(['name' => 'Sel', 'ordered_pack_quantity' => 5, 'final_pack_quantity' => 0])['ecart'] === -5.0, 'A removed article: zero is a quantity');
$check($read([['name' => 'Sel']])[0]['nom'] === 'Sel' && $read(['rows' => [['name' => 'Sel']]])[0]['nom'] === 'Sel', 'The list itself, or under rows');
$check($read([]) === [] && $read(['totals' => ['ordered_net' => 1]]) === [], 'No comparison, no line');
echo "Supplier changes: $checks checks\n";
