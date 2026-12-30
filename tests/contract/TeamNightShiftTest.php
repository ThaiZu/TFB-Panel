<?php
/** Night shifts in the team planning: a service that crosses midnight belongs to the day it starts, lasts 12 h at most, and the day view reads the day before. Fictitious team. */
$root = dirname(__DIR__, 2);
define('ROOT', 'https://panel.example/panel');
foreach (['gateway', 'common', 'documents', 'offices', 'staff', 'team'] as $module) require_once $root . "/services/ShopDashboard/$module.php";
use function App\User\Services\ShopDashboard\eqpServices;
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };

/* ── La lecture garde la nuit ─────────────────────────────────────────────────────────────────────────────────── */
$sv = static fn (int $id, int $emp, string $de, string $a): array => ['id_schedule' => $id, 'id_employee' => $emp, 'id_shop' => 3, 'work_date' => '2026-12-29', 'start_hour' => $de, 'end_hour' => $a];
$rep = [
    $sv(1, 7, '22:00:00', '06:00:00'),   // la nuit du fournil
    $sv(2, 8, '22:00:00', '23:59:59'),   // minuit du panel : pas une nuit
    $sv(3, 9, '23:55:00', '00:05:00'),   // dix minutes à cheval sur minuit
    $sv(4, 9, '08:00:00', '08:00:00'),   // vingt-quatre heures : jeté
    $sv(5, 9, '22:00:00', '11:00:00'),   // treize heures : jeté
];
$L = eqpServices($rep, 3, '2026-12-29');
$check(count($L) === 3, 'Trois services gardés sur cinq, les deux impossibles jetés');
$check(array_column($L, 'id') === [1, 2, 3], 'Triés sur l’heure de début');

$n = $L[0];
$check($n['de'] === '22:00' && $n['a'] === '06:00', 'La nuit garde ses heures d’horloge');
$check($n['lendemain'] === true && $n['fin'] === 1800, 'La nuit finit le lendemain, 1800 minutes après le début du jour');
$check($n['fin'] - 1320 === 480, 'La nuit dure huit heures');

$m = $L[1];
$check($m['a'] === '24:00' && $m['lendemain'] === false && $m['fin'] === 1440, 'Minuit du panel clôt la journée, ce n’est pas une nuit');
$check($m['fin'] - 1320 === 120, 'De 22:00 à minuit, deux heures');

$c = $L[2];
$check($c['de'] === '23:55' && $c['a'] === '00:05' && $c['lendemain'] === true, 'La courte nuit garde ses heures d’horloge');
$check($c['fin'] === 1445 && $c['fin'] - 1435 === 10, 'De 23:55 à 00:05, dix minutes et non moins mille quatre cent trente');

$check(eqpServices([$sv(6, 7, '22:00:00', '06:00:00')], 3, '2026-12-28') === [], 'Un service d’un autre jour reste dehors');

fwrite(STDOUT, "TeamNightShiftTest: $checks checks passed\n");
