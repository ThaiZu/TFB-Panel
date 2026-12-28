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
define('API_BASE_URL', 'https://months-' . bin2hex(random_bytes(6)) . '.test');
define('ROOT', '/panel');

$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException($test);
};
$api = new class extends ApiClient {
    public array $reads = [];
    public array $versions = [];
    public int $code = 200;
    public bool $skip = false;
    public function __construct() {}
    public function getMany(array $endpoints, int $timeoutSeconds, int $parallel = 4): array
    {
        $out = [];
        foreach ($endpoints as $key => $url) {
            parse_str(parse_url($url, PHP_URL_QUERY), $q);
            $type = $q['projection'] ?? basename(parse_url($url, PHP_URL_PATH));
            $this->reads[$type][] = $q;
            $data = [];
            if ($type === 'revisions' || $type === 'revenue') {
                foreach (explode(',', $q['months']) as $m) {
                    $data['months'][$m] = $type === 'revisions' ? ($this->versions[$m] ?? 'v1') : ($m === '2024-02' ? 100.123 : null);
                }
            } elseif ($type === 'monthly-summary') {
                foreach (SD\reportMonths($q['date_from'], $q['date_to']) as $m) {
                    if ($this->skip && $m === '2024-02') continue;
                    $data[] = ['period' => $m, 'transactions_count' => 3, 'total_sales' => 80.99,
                        'sales_before_corrections' => isset($this->versions[$m]) ? '90.12' : '90.11',
                        'total_tax' => 5.52, 'material_cost' => null];
                }
            } elseif ($type === 'kpis' || $type === 'product-category-groups') {
                foreach (explode(',', $q['periods']) as $end) {
                    $data['months'][substr($end, 0, 7)] = $type === 'kpis'
                        ? ['tickets' => 2, 'ca' => 13.25, 'products' => 3.5] : [];
                }
            } else {
                throw new RuntimeException($url);
            }
            $out[$key] = ['success'=>$this->code === 200, 'code'=>$this->code, 'data'=>$data];
        }
        return $out;
    }
};
ShopDashboard::open($api, 5, 42);
$_GET = ['exercice'=>2024];
$plan = SD\ep_plan(5);
$check(count($api->reads['monthly-summary']) === 1 && $api->reads['monthly-summary'][0] === [
    'date_from'=>'2023-01', 'date_to'=>'2024-12',
], 'The plan can be first to open the two years');
$check(count($api->reads['revenue']) === 1 && count($api->reads['product-category-groups']) === 2, 'Targets and six-month product batches');
$_GET = ['annees'=>'2023,2024'];
$perf = SD\ep_stores_perf(5);
$check(count($perf) === 24 && $perf[13]['caBudget'] === 100.12 && $perf[12]['caBudget'] === null, 'Budget, period order and empty target');
$check(count($api->reads['monthly-summary']) === 1 && count($api->reads['product-category-groups']) === 4, 'Only missing products are read');
$check($perf === SD\ep_stores_perf(5) && count($api->reads['product-category-groups']) === 4, 'Cached values include empty product lists');
$api->versions['2024-02'] = 'v2';
$api->skip = true;
$check(SD\monthReports(5, '2024-01', '2024-03') === null, 'An incomplete reply cannot supply a month');
$api->skip = false;
$corrected = SD\ep_stores_perf(5);
$check($corrected[13]['ca'] === 90.12 && $perf[13]['ca'] === 90.11, 'Refresh on a correction');
$check(end($api->reads['monthly-summary']) === ['date_from'=>'2024-02','date_to'=>'2024-02']
    && end($api->reads['product-category-groups'])['periods'] === '2024-02-29', 'Only the changed month was invalidated');
$check(count($api->reads['monthly-summary']) === 3, 'A partial response was retried');
foreach ([401,403,503] as $code) {
    $api->code = $code;
    $check(SD\monthReports(5, '2024-02', '2024-02') === null, 'Unreadable revisions never expose the cache');
}
$api->code = 200;
foreach ([[5,43,'fr'], [5,43,'pl'], [6,43,'pl']] as [$shop,$employee,$language]) {
    ShopDashboard::open($api, $shop, $employee);
    GlobalRegistry::set('lang_code', $language);
    SD\monthReports($shop, '2024-02', '2024-02');
}
$check(count($api->reads['monthly-summary']) === 6, 'Employee, language and shop isolation');
$today = date('Y-m');
$check(SD\monthAge($today) === 60 && SD\monthAge(SD\rptMoisPlus($today, -1)) === 900 &&
    SD\monthAge(SD\rptMoisPlus($today, -2)) === 86400, 'Month lifetimes');
$_GET = ['vue'=>'annee','date'=>'2024-12-31'];
$year = SD\ep_ventes_semaines(6);
$check(count($year['semaines']) === 12 && count($api->reads['kpis']) === 1 &&
    count(explode(',', $api->reads['kpis'][0]['periods'])) === 24, 'A single KPI read covers two years');
$check(SD\yearKpis(6, ['a'=>['2024-02-01','2024-02-12'],'b'=>['2023-02-01','2023-02-12']])['a']['ca'] === 13.25 &&
    end($api->reads['kpis'])['periods'] === '2024-02-12,2023-02-12', 'Partial comparators use their actual end');
echo "PASS sales dashboard monthly cache and projections\n";
