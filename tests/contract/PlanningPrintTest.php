<?php
/** The printed planning: the section on every page, the QR code of the employee app, a replacement under its hours. Fictitious team. */
$root = dirname(__DIR__, 2);
define('ROOT', 'https://panel.example/panel');
foreach (['gateway', 'common', 'documents', 'staff', 'team'] as $module) require_once $root . "/services/ShopDashboard/$module.php";
use function App\User\Services\ShopDashboard\{eqpAppUrl, eqpPlanningDocument};
$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void { if (!$ok) throw new RuntimeException($message); $checks++; };

$check(eqpAppUrl('https://panel.example/panel') === 'https://panel.example/employee/schedule', 'The employee app is beside the Panel');
$check(eqpAppUrl('http://panel.example/panel') === 'https://panel.example/employee/schedule', 'The sign-in of the app is never opened without https');
$check(eqpAppUrl('http://localhost/tfb/public') === '' && eqpAppUrl('/panel') === '', 'No code without a public address');

$days = array_map(static fn (int $i): array => ['date' => date('Y-m-d', strtotime("2026-12-28 +$i day")), 'services' => [], 'absences' => []], range(0, 13));
$days[0]['services'] = [['id' => 1, 'employe' => 1, 'de' => '04:00', 'a' => '12:00'], ['id' => 2, 'employe' => 2, 'de' => '12:30', 'a' => '18:30'], ['id' => 3, 'employe' => 3, 'de' => '12:30', 'a' => '18:30']];
$days[1]['services'] = [['id' => 4, 'employe' => 1, 'de' => '22:00', 'a' => '06:00', 'lendemain' => true, 'fin' => 1800]];
$days[0]['absences'] = [['service' => 2, 'employe' => 2, 'motif' => 'maladie', 'remplacantService' => 3]];
$sale = [['nom' => 'Vente', 'secteur' => null]];
$planning = ['jours' => $days, 'secteurs' => [['id' => 1, 'nom' => 'Pain & <Four>']], 'employes' => [
    ['id' => 1, 'nom' => 'Alain Roux', 'actif' => true, 'postes' => [['nom' => 'Boulanger', 'secteur' => 1]], 'secteurs' => [1]],
    ['id' => 2, 'nom' => 'Bernadette Lalle', 'actif' => true, 'postes' => $sale, 'secteurs' => []], ['id' => 3, 'nom' => 'Tom Dubois', 'actif' => true, 'postes' => $sale, 'secteurs' => []]]];
$app = 'https://panel.example/employee/schedule';

$each = eqpPlanningDocument($planning, 'departements', 'Test', $app);
$check(substr_count($each, 'class="pl-page"') === 4, 'Two weeks, two sections: four pages');
$check(preg_match_all('~<thead><tr class="dep">.*?</thead>~s', $each, $heads) === 4 && str_contains($heads[0][0], 'Pain &amp; &lt;Four&gt;') && str_contains($heads[0][1], 'Comptoir'), 'The name of the section repeats with the table');
$check(str_contains($heads[0][0], '1 personne · 16 h') && str_contains($heads[0][1], '2 personnes · 6 h'), 'People and hours of the section; a night counts its eight hours, an absence is not worked');
$check(str_contains($each, '22:00–06:00<sup>+1</sup>'), 'A night is printed with the mark of the day after');
$check(substr_count($each, 'class="pl-qr"') === 4 && substr_count($each, '"' . $app . '"') === 1, 'The code on every page');
$check(str_contains($each, '12:30–18:30<span class="rp">remplace Bernadette</span>') && str_contains($each, '>Absence<'), 'The replacement and the absence');

$all = eqpPlanningDocument($planning, 'magasin', 'Test', '');
$check(substr_count($all, 'class="pl-page"') === 2 && preg_match_all('~<thead><tr class="sec"><th>[^<]+</th><th>lun\. ~', $all) === 4, 'The whole shop: a page per week, each section with its days');
$check(!str_contains($all, 'pl-qr"') && !str_contains($all, '<script'), 'No empty frame without an address');
$check(!str_contains($each . $all, 'Par jour'), 'No total per day');
echo "Printed planning: $checks checks\n";
