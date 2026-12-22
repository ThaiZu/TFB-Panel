<?php
// Offline contract: fake transport only; no HTTP or database.
session_save_path(sys_get_temp_dir());
$root = dirname(__DIR__, 2);
require_once $root . '/public/vendor/autoload.php';
foreach (['core/ApiClient.php', 'core/Controller.php', 'core/GlobalRegistry.php', 'core/FranchiseCsrf.php',
    'repositories/Franchise/FranchiseOrderRepository.php', 'core/PanelDashboard.php', 'services/ShopDashboard/ShopDashboardScreen.php', 'controllers/Franchise/PreparationController.php'] as $file) require_once $root . '/' . $file;
if (!defined('ROOT')) define('ROOT', '/panel');

use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Franchise\FranchiseOrderRepository;
use App\User\Controllers\Franchise\PreparationController;

function workflowCheck(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
class WorkflowApi extends ApiClient
{
    public array $calls = [];
    public array $response = ['success' => true, 'code' => 200];
    public function __construct() {}
    public function post($endpoint, $data, ?int $timeoutMs = null) { $this->calls[] = [$endpoint, $data]; return $this->response; }
}
class WorkflowController extends PreparationController
{
    public array $rendered = [];
    public function view($name, $data = []) { $this->rendered = compact('name', 'data'); }
}

$api = new WorkflowApi();
$controller = new WorkflowController(new FranchiseOrderRepository($api));
GlobalRegistry::set('user', new class { public function getIdShop() { return 7; } });
$token = FranchiseCsrf::token();
workflowCheck(strlen($token) === 64 && $token === FranchiseCsrf::token(), 'Stable cookie-backed CSRF proof.');
foreach ([null, '', 'wrong', [$token]] as $invalid) {
    $_POST = ['expected_status' => '1', 'target_status' => '5', 'date' => '2026-09-07', '_csrf' => $invalid];
    $controller->transition(8);
    workflowCheck($api->calls === [], 'Invalid CSRF must not call API.');
    workflowCheck(http_response_code() === 403 && $controller->rendered['data']['errorKey'] === 'franchise_access_denied', 'CSRF error is visible.');
}
$_POST = ['expected_status' => '1', 'target_status' => '5', 'date' => '2026-09-07', '_csrf' => $token, 'shop_id' => 99, 'id_issuing_employee' => 99];
$controller->transition(8);
workflowCheck($api->calls === [['/panel/shops/7/franchise/orders/8/preparation-status', ['expected_status' => 1, 'target_status' => 5]]], 'Send only narrow transition using authenticated shop.');
workflowCheck(http_response_code() === 303, 'Redirect only after confirmed success.');
foreach ([403 => 'franchise_access_denied', 404 => 'franchise_not_found', 409 => 'franchise_status_conflict', 502 => 'franchise_load_error'] as $code => $key) {
    $api->response = ['success' => false, 'code' => $code];
    $controller->transition(8);
    workflowCheck(http_response_code() === $code && $controller->rendered['data']['errorKey'] === $key, 'Preserve transport failure and conflict.');
}
$before = count($api->calls);
$_POST['expected_status'] = ['1'];
$controller->transition(8);
workflowCheck(count($api->calls) === $before && http_response_code() === 422, 'Malformed status does not reach API.');
$_POST['expected_status'] = '1';
GlobalRegistry::set('user', null);
$controller->transition(8);
workflowCheck(count($api->calls) === $before && http_response_code() === 403, 'Missing authenticated shop blocks writes.');
$_POST = ['_csrf' => 'bad', 'cutoff_time' => '17:00', 'timezone' => 'Europe/Warsaw', 'version' => '0'];
$controller->saveSettings();
workflowCheck(count($api->calls) === $before, 'Settings protected by CSRF too.');
GlobalRegistry::set('user', new class { public function getIdShop() { return 7; } });
foreach (['bad', ['1'], '-1'] as $version) {
    $_POST = ['_csrf' => $token, 'cutoff_time' => '17:00', 'timezone' => 'Europe/Warsaw', 'version' => $version];
    $controller->saveSettings();
    workflowCheck(count($api->calls) === $before && http_response_code() === 422, 'Malformed settings version cannot be coerced into valid write.');
}
$_GET = ['date' => 'invalid'];
$controller->dashboard();
workflowCheck($controller->rendered['data']['orderAssetVersions']['editor'] === substr(hash_file('sha256', $root . '/public/assets/js/customer-order-editor.js'), 0, 12), 'Editor cache key follows deployed script content, not a manual release number.');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
echo "PanelFranchiseWorkflowTest: OK\n";
