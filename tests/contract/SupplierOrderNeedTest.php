<?php
/** The need of a supplier carries its sale periods and the supplier's own dates, for the filters of the new order; and every delivery date of the calendar. */
require dirname(__DIR__, 2) . '/services/ShopDashboard/purchases.php';
use function App\User\Services\ShopDashboard\{achBesoin, achPeriode};
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };
$line = static fn (array $more): array => achBesoin([$more + ['id_material' => 1, 'material_name' => 'Bûche']])[0];

$christmas = ['id' => '4', 'name' => '🎄 Noël', 'start_date' => '2025-12-01', 'end_date' => '2026-01-06 00:00:00', 'is_recurring' => 1, 'color' => 'x'];
$check($line(['availability_periods' => [$christmas]])['periodes'] === [['id' => 4, 'nom' => '🎄 Noël', 'du' => '2025-12-01', 'au' => '2026-01-06', 'chaque' => true]], 'A sale period, its days and whether it comes back every year');
$check($line(['availability_periods' => [['id' => 5, 'name' => 'Été']]])['periodes'] === [['id' => 5, 'nom' => 'Été', 'du' => null, 'au' => null, 'chaque' => false]], 'A period without dates keeps its name');
$check($line(['availability_periods' => ['x', ['id' => 0, 'name' => 'A'], ['id' => 6, 'name' => ' ']]])['periodes'] === [], 'Without an id or a name: left out');
$check($line(['supplier_availability_periods' => [['id' => 9, 'available_from' => '2026-12-01', 'available_to' => '2027-01-08'], ['id' => 10, 'available_from' => '2026-12-01', 'available_to' => '2027-01-08'], ['id' => 11, 'available_from' => null, 'available_to' => '']]])['dispos'] === [['du' => '2026-12-01', 'au' => '2027-01-08']], 'The same dates once; no date at all: left out');
$bare = $line([]);
$check($bare['periodes'] === [] && $bare['dispos'] === [], 'Nothing said: nothing');
$check($line(['availability_periods' => null, 'supplier_availability_periods' => 'x'])['dispos'] === [], 'An unexpected answer does not break the need');

$now = new DateTimeImmutable('2026-12-30 09:00', new DateTimeZone('Europe/Brussels'));
$sl = ['jours' => [2, 3, 4, 5, 6], 'delai' => 24];
$p = achPeriode([], $sl, $now);
$check($p['calendrier'][0] === '2026-12-31' && end($p['calendrier']) === '2027-01-30' && count($p['calendrier']) === 23, 'Every delivery of five weeks, from the Monday of the first one');
$check(count($p['livraisons']) === 6 && $p['livraison'] === '2026-12-31', 'The short list keeps six');
$p = achPeriode(['livraison' => '2027-01-26'], $sl, $now);
$check($p['livraison'] === '2027-01-26' && $p['tenir'] === '2027-01-27' && end($p['livraisons']) === '2027-01-26' && count($p['livraisons']) === 7, 'A later day of the calendar is kept, and stays in the short list');
$check(achPeriode(['livraison' => '2027-02-02'], $sl, $now)['livraison'] === '2026-12-31', 'Beyond the calendar: the next delivery');
$late = achPeriode(['livraison' => '2027-01-27'], ['jours' => [3], 'delai' => 72], $now);
$check($late['calendrier'][0] === '2027-01-06' && $late['suites'] !== [] && $late['tenir'] === '2027-02-03', 'Once a week and a long notice: the calendar starts with the first delivery');
$free = achPeriode([], ['jours' => [], 'delai' => 0], $now);
$check($free['calendrier'][0] === '2026-12-30' && end($free['calendrier']) === '2027-01-31', 'Without known days, every day');
echo "PASS: supplier order need, $checks checks.\n";
