<?php
declare(strict_types=1);

use App\User\Core\ApiClient;
use App\User\Services\ShopDashboard as SD;
use App\User\Services\ShopDashboard\ShopDashboard;

$root = dirname(__DIR__, 2);
require_once $root . '/core/ApiClient.php';
require_once $root . '/core/GlobalRegistry.php';
require_once $root . '/services/ShopDashboard/ReadingStore.php';
require_once $root . '/services/ShopDashboard/ShopDashboard.php';
define('API_BASE_URL', 'https://stats-' . bin2hex(random_bytes(6)) . '.test');
define('ROOT', '/panel');

$check = static function (bool $ok, string $what): void {
    if (!$ok) throw new RuntimeException($what);
};
$api = new class extends ApiClient {
    public array $calls = [];
    public int $code = 200;
    public ?string $missing = null;
    public bool $incomplete = false;
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $out = [];
        foreach ($endpoints as $key => $url) {
            parse_str(parse_url($url, PHP_URL_QUERY), $q);
            $mode = $q['dashboard'] ?? 'other';
            $this->calls[] = [$mode, $q, $url, $parallel];
            $days = [];
            if ($mode !== 'other') {
                $dates = SD\daysBetween($q['date'], $q['through']);
                if (count($dates) > 31) throw new RuntimeException('Request too large');
                foreach ($dates as $date) {
                    if ($date === $this->missing) continue;
                    $closed = $date === '2024-02-02';
                    $till = ['sales_before_corrections' => $closed ? '0.00' : '106.00'];
                    $hour = ['hour_from' => '08:00:00', 'transactions_qty' => 3, 'income' => '106.00'];
                    $days[$date] = match ($mode) {
                        'calendar' => $till,
                        'days' => $till + ['sales_after_corrections' => '100.00', 'tax' => '6.00',
                            'employee_cost' => '10.00', 'shop_cost' => '4.00',
                            'material_cost' => '8.00', 'cost_complete' => !$this->incomplete],
                        'hours' => $closed ? [] : [$hour + ['material_cost' => '8.00', 'employee_cost' => '10.00']],
                        'turnover-hours' => $closed ? [] : [$hour],
                    };
                }
            }
            $out[$key] = ['success' => $this->code === 200, 'code' => $this->code,
                'data' => $mode === 'other' ? [] : ['days' => $days]];
        }
        return $out;
    }
};
ShopDashboard::open($api, 5, 42);
$_GET = ['vue' => 'mois', 'date' => '2024-02-03', 'projection' => 'calendar'];
$api->missing = '2024-02-03';
$strip = SD\ep_exploitation_periode(5)['magasins'][0]['jours'];
$check(count($strip) === 29 && $strip[0]['ca'] === 106.0, 'Leap month and uncorrected Z');
$check($strip[1]['ferme'] && !$strip[1]['nonLu'] && $strip[2]['nonLu'], 'Closed and unread differ');
$check(array_column($api->calls, 0) === ['calendar', 'other'], 'Calendar and targets only');
$api->missing = null;
$values = SD\dailyTakings(5, ['2024-02-03', '2024-02-02', '2024-02-01']);
$check($api->calls[2][1]['date'] === '2024-02-03' && $api->calls[2][1]['through'] === '2024-02-03', 'Only retry missing day');
$check($values === ['2024-02-03' => 106.0, '2024-02-01' => 106.0], 'Ordered positive takings');
$api->calls = [];
$days = SD\daysBetween('2024-01-31', '2024-02-29');
$rows = SD\dayResults(5, $days, $missing);
$check(count($rows) === 29 && $missing === [] && $rows['2024-02-01']['tickets'] === 3, 'Tickets counted by receipts');
$check($rows['2024-02-01']['mat'] === 8.0 && $rows['2024-02-01']['ca'] === 106.0, 'Preserve complete cost and gross');
$check(array_column($api->calls, 0) === ['days', 'days', 'turnover-hours', 'turnover-hours'], 'Two reads per month, no product estimate');
SD\dayResults(5, $days);
$check(count($api->calls) === 4, 'Cache includes days without sales');
$full = SD\dayHours(5, ['2024-02-01']);
$check($full['2024-02-01'][0]['mat'] === 8.0 && count($api->calls) === 5, 'Full hours use a separate key');
$api->incomplete = true;
$rows = SD\dayResults(5, ['2024-03-01']);
$check($rows['2024-03-01']['mat'] === null && str_contains(end($api->calls)[2], 'product-category-groups'), 'Estimate only when needed');
$api->calls = [];
foreach ([401, 403, 503] as $code) {
    $api->code = $code;
    $check(SD\dailyTakings(5, ['2024-03-03']) === [], 'Unavailable is never a sale');
}
$api->code = 200;
SD\dailyTakings(5, ['2024-03-03']);
ShopDashboard::open($api, 5, 43);
SD\dailyTakings(5, ['2024-03-03']);
ShopDashboard::open($api, 6, 43);
SD\dailyTakings(6, ['2024-03-03']);
GlobalRegistry::set('lang_code', 'de');
SD\dailyTakings(6, ['2024-03-03']);
$check(count($api->calls) === 7, 'Isolate shop, account and language, never cache errors');
SD\productSales(6, ['a' => ['2024-01-01', '2024-02-01']], true);
$check(end($api->calls)[1]['projection'] === 'quantities' && end($api->calls)[3] === 2, 'Bound product requests');
echo "PASS sales dashboard ranges\n";
