<?php
/**
 * The number of deliveries a supplier takes for one order (`max_deliveries_per_order` of `order-config`), as the purchases
 * layer passes it on. The screen keeps a single delivery until the field is checked on the shared TEST: this only reads it.
 */
require dirname(__DIR__, 2) . '/services/ShopDashboard/purchases.php';
use function App\User\Services\ShopDashboard\achConditions;
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$how = static fn (mixed $value): int => achConditions(['max_deliveries_per_order' => $value], null)['livraisons'];

$check(achConditions(null, null)['livraisons'] === 1, 'No answer at all: one delivery');
$check(achConditions([], null)['livraisons'] === 1, 'A supplier without the field: one delivery');
$check($how(1) === 1 && $how(2) === 2, 'The two values of TF Buddy are kept');
$check($how('2') === 2, 'The number as text is read');
foreach ([0, 3, -1, null, '', 'deux', 1.5, true, [2]] as $bad) { $check($how($bad) === 1, 'Anything else means one delivery: ' . json_encode($bad)); }

// The field travels beside the rest of the conditions, which it must not disturb.
$cond = achConditions(['max_deliveries_per_order' => 2, 'min_order_value' => 100, 'currency_code' => 'EUR',
    'tiers' => [['tier_order' => 2, 'min_order_value' => 200, 'max_order_value' => null, 'fee_amount' => 0], ['tier_order' => 1, 'min_order_value' => 0, 'max_order_value' => 200, 'fee_amount' => 10]]],
    ['delivery_days' => [2, 6], 'lead_time_hours' => 24]);
$check($cond['livraisons'] === 2 && $cond['minimum'] === 100.0 && $cond['devise'] === 'EUR' && $cond['delai'] === 24 && $cond['jours'] === [2, 6], 'Beside the minimum, the currency, the days and the delay');
$check($cond['paliers'] === [['des' => 0.0, 'jusque' => 200.0, 'frais' => 10.0], ['des' => 200.0, 'jusque' => null, 'frais' => 0.0]], 'The tiers stay in their order');

echo "PASS: supplier deliveries limit, $checks checks.\n";
