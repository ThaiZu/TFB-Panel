<?php
declare(strict_types=1);

/** Rapports › Période: the sales of a period against the same period a year earlier (services/ShopDashboard/period_comparison.php). */

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
foreach (['ReadingStore', 'ShopDashboard'] as $class) require_once $root . '/services/ShopDashboard/' . $class . '.php';
// Its own address: the readings kept by this test are never those of a real server.
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'https://comparison-' . bin2hex(random_bytes(6)) . '.test');
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$checks = 0;
$check = static function (bool $ok, string $what) use (&$checks): void { $checks++; if (!$ok) throw new RuntimeException($what); };

/**
 * Each day sells 100 € in 10 tickets in 2026 and 80 € in 10 tickets before; closed on Sundays; nothing before 2025.
 * These are the takings of the till report (daily and monthly summaries); statistics/sales/kpis says 2 % more, as TF Buddy does.
 */
$api = new class extends ApiClient {
    public array $calls = [];
    public array $down = [];
    public ?array $kpis = null;
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        return array_map(function (string $path): array {
            $this->calls[] = $path;
            foreach ($this->down as $part) if (str_contains($path, $part)) return ['success' => false, 'data' => null, 'code' => 500];
            return ['success' => true, 'code' => 200, 'data' => $this->answer($path)];
        }, $endpoints);
    }
    public function exchange(string $method, string $endpoint, ?array $body = null, int $timeoutSeconds = 25, bool $decode = true, ?string $language = null): array
    {
        return ['code' => 200, 'type' => 'application/json', 'data' => str_contains($endpoint, 'products/available') ? [['id' => 1, 'tax_value_percent' => 6], ['id' => 2, 'tax_value_percent' => 6]]
            : ['data' => ['representative_name' => 'Atelier by Test - Exemple']]];
    }
    private function takings(string $from, string $to, ?int &$days = 0): int
    {
        $sum = 0; $days = 0;
        for ($d = $from; $d <= $to; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if (date('N', strtotime($d)) === '7' || $d < '2025-01-01') continue;
            $days++; $sum += $d >= '2026-01-01' ? 100 : 80;
        }
        return $sum;
    }
    private function answer(string $path): array
    {
        parse_str((string) parse_url($path, PHP_URL_QUERY), $q);
        if (str_contains($path, '/daily-summary')) {
            $rows = [];
            foreach (SD\daysBetween($q['date'], $q['through']) as $day) {
                if (in_array("date=$day", $this->down, true)) continue;
                $z = $this->takings($day, $day);
                $rows[$day] = ['sales_before_corrections' => (string) $z, 'sales_after_corrections' => $z - 1];
            }
            return ['days' => $rows];
        }
        if (str_contains($path, '/monthly-summary')) {
            if (($q['projection'] ?? '') === 'revisions') {
                return ['months' => array_fill_keys(explode(',', $q['months']), 'v1')];
            }
            $months = [];
            for ($m = $q['date_from']; $m <= $q['date_to']; $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
                $z = $this->takings($m . '-01', date('Y-m-t', strtotime($m . '-01')));
                if ($z > 0) $months[] = ['period' => $m, 'transactions_count' => 1, 'total_sales' => $z - 5, 'sales_before_corrections' => (string) $z];
            }
            return ['data' => $months];
        }
        if ($this->kpis !== null) return $this->kpis;
        $sum = $this->takings($q['date_from'], $q['date_to'], $days);
        if (str_contains($path, '/kpis')) return ['data' => ['total_sales' => $days ? $sum * 1.02 : null, 'transactions_count' => $days * 10]];
        if (!$days) return ['data' => []];
        $line = static fn (int $id, string $cat, float $ttc, float $cost): array => ['product_id' => $id, 'product_name' => 'P' . $id, 'group_name' => 'G', 'category_name' => $cat,
            'sold_qty' => 5, 'sales_value' => $ttc, 'sales_net' => $ttc / 1.06, 'total_cost' => $cost];
        return ['data' => $q['date_from'] >= '2026-01-01' ? [$line(1, 'Pains', 106, 25), $line(2, 'Boissons', 212, 0)] : [$line(1, 'Pains', 53, 20), $line(3, 'Traiteur', 106, 50)]];
    }
};
$ask = static function (array $query) use ($api): array {
    http_response_code(200); $api->calls = [];
    $_GET = $query;
    ShopDashboard::open($api, 7, null);
    return ShopDashboard::handle('GET', '/dashboard/rapports/periode');
};
ShopDashboard::open($api, 7, null);

// 1. The same period a year earlier.
$check(SD\yearBefore('2026-11-01', '2026-11-30', 'dates') === ['2025-11-01', '2025-11-30'], 'Same dates');
$check(SD\yearBefore('2026-11-02', '2026-11-08', 'jours') === ['2025-11-03', '2025-11-09'], 'Same weekdays: a Monday against a Monday');
$check(SD\yearBefore('2027-11-08', '2027-11-14', 'jours') === ['2026-11-02', '2026-11-08'], 'After a year of 53 weeks: week 45 against week 45');
$check(SD\yearBefore('2026-12-28', '2027-01-03', 'jours') === ['2025-12-29', '2026-01-04'], 'Week 53 against a year of 52');
$check(SD\yearBefore('2028-02-29', '2028-02-29', 'dates') === null, 'A 29 February alone has no counterpart');
$check(SD\yearBefore('2028-02-01', '2028-02-29', 'dates') === ['2027-02-01', '2027-02-28'], 'A leap February against a short one');
$check(SD\yearBefore('2029-02-01', '2029-02-28', 'dates') === ['2028-02-01', '2028-02-29'], 'A short February against a leap one');
$check(SD\yearBefore('2029-02-28', '2029-02-28', 'dates') === ['2028-02-28', '2028-02-28'], 'One day stays one day');

// 2. The lines follow each other without a hole or an overlap.
foreach (['jour', 'semaine', 'mois'] as $by) {
    $next = '2025-12-20';
    foreach (SD\comparisonLines('2025-12-20', '2026-02-10', $by) as [, , $a, $b]) { $check($a === $next && $a <= $b, 'Lines by ' . $by); $next = SD\dayPlus($b, 1); }
    $check($next === '2026-02-11', 'The last line ends with the period, by ' . $by);
}
$check(array_column(SD\comparisonLines('2026-11-01', '2026-11-30', 'semaine'), 0) === ['1 nov.', '2 – 8 nov.', '9 – 15 nov.', '16 – 22 nov.', '23 – 29 nov.', '30 nov.'], 'Weeks from Monday to Sunday');
$check(SD\comparisonLines('2026-10-15', '2026-11-30', 'mois')[0][1] === '15 – 31 oct.' && SD\comparisonLines('2026-10-15', '2026-11-30', 'mois')[1][1] === '', 'A partial month says its days');

// 3. November 2026: 25 open days against 25 (five Sundays each year).
$d = $ask(['du' => '2026-11-01', 'au' => '2026-11-30', 'cmp' => 'dates', 'par' => 'semaine']);
$check($d['ok'] && $d['texte'] === '1 – 30 nov. 2026 face à 1 – 30 nov. 2025' && $d['nonLues'] === 0 && !$d['sansAujourdhui'], 'The period is said');
$check($d['total']['n'] === ['ca' => 2500.0, 'tickets' => 250, 'panier' => 10.0] && $d['total']['p']['ca'] === 2000.0, 'The totals of both years');
$check(((array) $d['total']['e'])['ca'] === [500.0, 25.0] && ((array) $d['total']['e'])['tickets'][1] === 0.0, 'The gaps');
$check(abs(array_sum(array_map(static fn ($l) => $l['n']['ca'] ?? 0, $d['lignes'])) - 2500) < 0.01 && abs(array_sum(array_map(static fn ($l) => $l['p']['ca'] ?? 0, $d['lignes'])) - 2000) < 0.01, 'The lines add up to the totals');
$check($d['lignes'][0]['n'] === null && !$d['lignes'][0]['nonLu'] && $d['lignes'][0]['p']['ca'] === 80.0 && ((array) $d['lignes'][0]['e'])['ca'] === [null, null], 'A closed day is empty, neither a zero nor unread');
$check(count($api->calls) === count(array_unique($api->calls)) && count(array_filter($api->calls, static fn ($c) => str_contains($c, 'monthly-summary?date_from='))) === 2, 'Each period is read once');
$ask(['du' => '2026-11-01', 'au' => '2026-11-30', 'cmp' => 'dates', 'par' => 'semaine']);
$check(count($api->calls) === 2 && count(array_filter($api->calls, static fn ($path) => str_contains($path, 'projection=revisions'))) === 2,
    'Only the two revisions are checked on a warm range');

$d = $ask(['du' => '2026-11-02', 'au' => '2026-11-08', 'cmp' => 'jours', 'par' => 'jour']);
$check($d['lignes'][0]['lib'] === 'lun. 2 nov.' && $d['lignes'][0]['n1Jour'] === 'lun. 3 nov.' && $d['total']['n']['ca'] === 600.0 && $d['total']['p']['ca'] === 480.0, 'Weekday against weekday');
$d = $ask(['du' => '2026-11-01', 'au' => '2026-11-30', 'cmp' => 'jours', 'par' => 'semaine']);
$check($d['lignes'][1]['lib'] === 'S45' && $d['lignes'][1]['sous'] === '2 – 8 nov.' && $d['lignes'][1]['n1Jour'] === 'S45 · 3 – 9 nov.' && $d['lignes'][1]['p']['ca'] === 480.0, 'Week 45 against week 45');
$check(abs(array_sum(array_map(static fn ($l) => $l['p']['ca'] ?? 0, $d['lignes'])) - $d['total']['p']['ca']) < 0.01, 'The weeks a year earlier add up to their total');
$T = SD\comparisonTable(7, SD\comparisonAsked($_GET)); [$head, $lines] = SD\comparisonCsv($T);
$check(array_slice($head, 0, 4) === ['Semaine', 'Du', 'Au', 'Semaine N-1'] && array_slice($lines[1], 0, 4) === ['S45', '02/11/2026', '08/11/2026', 'S45 · 3 – 9 nov.'] && count($lines[6]) === count($head), 'The weeks in the files');
$sheet = SD\comparisonSheet($T, 'Exemple');
$check(count($sheet['total']) === count($sheet['entetes']) && count($sheet['formats']) === count($sheet['entetes']), 'The weeks in the workbook');
$d = $ask(['du' => '2025-11-01', 'au' => '2025-11-30', 'cmp' => 'dates', 'par' => 'mois']);
$check($d['total']['n']['ca'] === 2000.0 && $d['total']['p'] === null && $d['nonLues'] === 0, 'A shop without sales a year earlier');
$d = $ask(['du' => '2026-10-01', 'au' => '2026-11-30', 'cmp' => 'sans', 'par' => 'mois']);
$check(count($d['lignes']) === 2 && $d['lignes'][1]['lib'] === 'Novembre 2026' && $d['total']['p'] === null && !str_contains($d['texte'], 'face'), 'Without comparison');
$check(array_filter($api->calls, static fn ($c) => str_contains($c, '2025')) === [], 'Without comparison, the year before is not read');

$whole = static fn (array $calls): int => count(array_filter($calls, static fn ($c) => str_contains($c, 'daily-summary')));
$d = $ask(['du' => '2026-01-01', 'au' => '2026-10-31', 'cmp' => 'jours', 'par' => 'mois']);
$check($d['nonLues'] === 0 && $d['total']['n']['ca'] === 26100.0 && $d['total']['p']['ca'] === 20880.0 && $whole($api->calls) < 30, 'Months against the same weekdays: the months less a few days');
$check(abs(array_sum(array_map(static fn ($l) => $l['p']['ca'], $d['lignes'])) - 20880) < 0.01, 'And they still add up');
$d = $ask(['du' => '2026-01-01', 'au' => '2026-10-31', 'cmp' => 'dates', 'par' => 'mois']);
$check($d['lignes'][9]['n']['ca'] === 2700.0 && $whole($api->calls) === 0, 'Whole months are read at once');

// 4. By category: the rules of Ventes et marge.
$d = $ask(['du' => '2026-11-01', 'au' => '2026-11-30', 'cmp' => 'dates', 'par' => 'categorie']);
$check(array_column($d['lignes'], 'lib') === ['Boissons', 'Pains', 'Traiteur'], 'The biggest first, then what only sold a year earlier');
$check($d['lignes'][1]['n']['ca'] === 100.0 && $d['lignes'][1]['n']['marge'] === 75.0 && $d['lignes'][1]['p']['marge'] === 60.0 && ((array) $d['lignes'][1]['e'])['marge'][0] === 15.0, 'The margin and its gap in points');
$check($d['lignes'][0]['n']['marge'] === null && $d['total']['n']['ca'] === 300.0 && $d['total']['n']['marge'] === 75.0, 'An unknown cost stays out of the margin');

// 5. Today, refusals and failures.
$today = SD\rptAujourdhui();
$d = $ask(['du' => SD\dayPlus($today, -6), 'au' => $today, 'par' => 'jour']);
$check($d['sansAujourdhui'] && $d['fin'] === SD\dayPlus($today, -1) && count($d['lignes']) === 6, 'The day in progress is left out');
foreach ([[$today, $today], ['2026-11-30', '2026-11-01'], ['2026-02-30', '2026-03-01'], ['2026-11-01', SD\dayPlus($today, 1)], ['2025-01-01', '2026-06-01']] as [$a, $b]) {
    $d = $ask(['du' => $a, 'au' => $b]);
    $check(isset($d['error']) && http_response_code() === 400 && $api->calls === [], 'Refused: ' . $a . ' ' . $b);
}
$ask(['du' => '2026-01-01', 'au' => '2026-06-30', 'par' => 'jour']);
$check(http_response_code() === 400 && $api->calls === [], 'Day by day stops at 62 days');
$api->down = ['date=2026-09-09'];
$d = $ask(['du' => '2026-09-01', 'au' => '2026-09-30', 'par' => 'semaine']);
$check($d['nonLues'] === 1 && $d['lignes'][1]['nonLu'] && $d['lignes'][1]['n']['ca'] === null && !$d['lignes'][0]['nonLu'] && $d['total']['n']['ca'] === 2600.0, 'A line TF Buddy does not give is said unread');
$_GET = ['type' => 'comparaison-csv', 'du' => '2026-09-01', 'au' => '2026-09-30', 'par' => 'semaine'];
$check(isset(ShopDashboard::handle('GET', '/dashboard/rapports/document')['error']) && http_response_code() === 502, 'No file with a missing line');
$api->down = [];
$check($ask(['du' => '2026-09-01', 'au' => '2026-09-30', 'par' => 'semaine'])['nonLues'] === 0 && count(array_filter($api->calls, static fn ($path) => !str_contains($path, 'projection=revisions'))) === 1, 'Read again, only what was missing');
$api->down = ['/shops/7'];
$check(isset($ask(['du' => '2026-08-04', 'au' => '2026-08-29'])['error']) && http_response_code() === 502, 'Nothing read: an error, never zeros');
$check(isset($ask(['du' => '2026-08-04', 'au' => '2026-08-29', 'par' => 'categorie'])['error']) && http_response_code() === 502, 'Same for the categories');
$api->down = []; $api->kpis = ['message' => 'maintenance'];
$check(isset($ask(['du' => '2026-08-04', 'au' => '2026-08-29'])['error']), 'An answer of another shape is not a zero');
$api->kpis = null;

// 6. The files carry the table of the screen.
$table = static function (array $q) use ($ask): array { return SD\comparisonTable(7, SD\comparisonAsked($q)); };
$ask(['du' => '2026-11-01', 'au' => '2026-11-30']);
$T = $table(['du' => '2026-11-01', 'au' => '2026-11-30', 'par' => 'semaine']);
[$head, $lines] = SD\comparisonCsv($T);
$check($head === ['Du', 'Au', 'CA TTC', 'CA TTC N-1', 'CA TTC écart', 'CA TTC écart %', 'Tickets', 'Tickets N-1', 'Tickets écart %', 'Panier moyen', 'Panier moyen N-1', 'Panier moyen écart %'], 'The columns of the CSV');
$check(count($lines) === 7 && $lines[1][0] === '02/11/2026' && $lines[6][0] === 'Total' && $lines[6][2] === 2500.0 && $lines[6][5] === 25.0, 'The lines of the CSV');
foreach (array_merge([$head], $lines) as $l) $check(count($l) === 12, 'Each line has its columns');
$sheet = SD\comparisonSheet($T, 'Exemple');
$check($sheet['total'][5] === 0.25 && $sheet['formats'][5] === 'pct' && count($sheet['formats']) === 12 && count($sheet['largeurs']) === 12, 'A % is a fraction in the workbook');
$check(str_starts_with(SD\xlsxClasseur([$sheet]), 'PK'), 'The workbook is written');
$m = SD\dmMagasinDe(['representative_name' => 'Atelier by Test - Exemple']);
$C = $table(['du' => '2026-11-01', 'au' => '2026-11-30', 'par' => 'categorie']);
foreach ([[$T, $C['total']], [$C, $C['total']], [$T, null], [$table(['du' => '2026-11-01', 'au' => '2026-11-30', 'cmp' => 'sans']), null]] as [$t, $margin]) {
    $html = SD\comparisonPage($t, $margin, $m);
    $check(preg_match('/<thead><tr>(.*?)<\/tr>/s', $html, $h) === 1 && preg_match('/<tr class="tot">(.*?)<\/tr>/s', $html, $f) === 1 && substr_count($h[1], '<th') === substr_count($f[1], '<td'), 'The printed total has the columns of the head');
}
$check(str_contains(SD\comparisonPage($T, $C['total'], $m), "2\u{00A0}500,00\u{00A0}€") && str_contains(SD\comparisonPage($T, $C['total'], $m), "+25,0\u{00A0}%"), 'The printed figures');

echo "PASS: period comparison ({$checks} checks)\n";
