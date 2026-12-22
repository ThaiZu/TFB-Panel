<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/core/PanelDashboard.php';
require_once dirname(__DIR__, 2) . '/services/ShopDashboard/ShopDashboardScreen.php';
use App\User\Controllers\Document\SalesReportController;
use App\User\Services\ReportService;

function checkSalesReport($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$dispatcher = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/routes.php');
foreach (['/reports/sales/daily'=>'daily', '/reports/sales/monthly'=>'monthly', '/reports/sales/range'=>'range', '/reports/sales/margin'=>'margin', '/reports/sales/margin/csv'=>'marginCsv', '/Report/sales/marge'=>'legacyMargin'] as $path=>$method) {
    $route = $dispatcher->dispatch('GET', $path);
    checkSalesReport($route[0] === FastRoute\Dispatcher::FOUND && $route[1]['controller'] === SalesReportController::class && $route[1]['method'] === $method, "Route $path");
}
class MarginReportFixture extends ReportService {
    public array $calls = [];
    public bool $fail = false;
    public function __construct() {}
    public function getSalesMarginReportDocument($from, $to) {
        $this->calls[] = [$from, $to];
        return $this->fail ? ['success'=>false] : ['success'=>true, 'data'=>"%PDF-fixture\n%%EOF", 'filename'=>'margin.pdf'];
    }
    public function getSalesMarginReportCsv($from, $to) {
        $this->calls[] = [$from, $to, 'csv'];
        return $this->fail ? ['success'=>false] : ['success'=>true, 'data'=>"category;product;total;cost_price;margin;profit\n", 'filename'=>'margin.csv'];
    }
}
class MarginControllerFixture extends SalesReportController {
    public array $rendered = [];
    public function __construct() {}
    public function view($name, $data = []) { $this->rendered = [$name, $data]; }
}
$controller = new MarginControllerFixture();
$service = new MarginReportFixture();
$property = new ReflectionProperty(SalesReportController::class, 'reportService');
$property->setAccessible(true); $property->setValue($controller, $service);
$_GET = []; $controller->margin();
checkSalesReport(count($service->calls) === 0 && $controller->rendered[0] === 'report/sale/margin', 'Initial page must not download');
foreach ([['date_from'=>'2026-02-30','date_to'=>'2026-03-01'], ['date_from'=>'2026-09-15','date_to'=>'2026-09-01'], ['date_from'=>'2026-09-01']] as $query) {
    $_GET = $query; $controller->margin();
    checkSalesReport(count($service->calls) === 0 && $controller->rendered[1]['reportErrorKey'], 'Invalid range must not call API');
}
$_GET = ['date_from'=>'2026-09-15','date_to'=>'2026-09-15'];
ob_start(); $response = $controller->margin(); $output = ob_get_clean();
checkSalesReport($output === '' && $response->getContent() === "%PDF-fixture\n%%EOF" && $response->headers->get('Content-Type') === 'application/pdf', 'PDF must not contain rendered HTML');
$service->fail = false; $_GET = ['date_from'=>'2026-09-15','date_to'=>'2026-09-15'];
$csv = $controller->marginCsv();
checkSalesReport($csv->getContent() === "category;product;total;cost_price;margin;profit\n" && str_starts_with($csv->headers->get('Content-Type'), 'text/csv'), 'CSV must download raw report data');
$service->fail = true; $controller->margin();
checkSalesReport($controller->rendered[1]['reportErrorKey'] === 'correction_report_load_error', 'API failure must render error');
if (!defined('ROOT')) define('ROOT', '/panel');
$redirect = $controller->legacyMargin();
checkSalesReport($redirect->getTargetUrl() === '/panel/reports/sales/margin?date_from=2026-09-15&date_to=2026-09-15', 'Redirect must preserve range');
echo "PASS: sales routes, margin validation, PDF isolation, errors and legacy redirect\n";
