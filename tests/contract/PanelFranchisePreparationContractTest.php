<?php
session_save_path(sys_get_temp_dir());
// Local-only executable contract test: no HTTP, database or container bootstrap.
require_once dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/core/PanelDashboard.php';
require_once dirname(__DIR__, 2) . '/services/ShopDashboard/ShopDashboardScreen.php';
require_once dirname(__DIR__, 2) . '/core/ApiClient.php';
require_once dirname(__DIR__, 2) . '/core/Controller.php';
require_once dirname(__DIR__, 2) . '/core/GlobalRegistry.php';
require_once dirname(__DIR__, 2) . '/repositories/Franchise/FranchiseOrderRepository.php';
require_once dirname(__DIR__, 2) . '/controllers/Franchise/PreparationController.php';
require_once dirname(__DIR__, 2) . '/core/FranchiseCsrf.php';

use App\User\Core\ApiClient;
use App\User\Repositories\Franchise\FranchiseOrderRepository;
use App\User\Controllers\Franchise\PreparationController;

function check(bool $value, string $message): void
{
    if (!$value) {
        throw new RuntimeException($message);
    }
}

class FranchiseFakeApi extends ApiClient
{
    public array $calls = [];
    public array $response = [];
    public function __construct() {}
    public function get($endpoint, $decode_json = true)
    {
        $this->calls[] = $endpoint;
        return $this->response;
    }
}

class FranchiseCapturedController extends PreparationController
{
    public array $rendered = [];
    public function view($name, $data = []) { $this->rendered = ['name' => $name, 'data' => $data]; }
}

$root = dirname(__DIR__, 2);
$api = new FranchiseFakeApi();
$repository = new FranchiseOrderRepository($api);
$order = ['id' => 9, 'id_shop' => 7, 'id_client' => 2, 'client_name' => '<script>client</script>',
    'comment' => '<img src=x onerror=alert(1)>', 'pick_up_datetime' => '2026-09-07 12:00:00',
    'id_order_status' => 5, 'order_status' => 'IN_PRODUCTION',
    'products' => [['id' => 1, 'id_product' => 42, 'name' => '<b>Food</b>', 'quantity' => '1.500',
        'weight_grams' => 750, 'id_product_portion' => 3, 'product_portion_type' => 'HALF']]];
$api->response = ['success' => true, 'code' => 200, 'data' => ['date' => '2026-09-07', 'orders' => [$order]]];
check($repository->getOrders(7, '2026-09-07')['orders'][0] === $order, 'Preserve canonical order and decimal quantity.');
check($api->calls[0] === '/panel/shops/7/franchise/orders?date=2026-09-07', 'Use scoped API date contract.');
$api->response['data'] = $order;
check($repository->getOrder(7, 9) === $order, 'Read detail.');
foreach ([['success' => false, 'code' => 403], ['success' => true, 'data' => '<html>login</html>'],
    ['success' => true, 'data' => array_replace($order, ['id_shop' => 8])]] as $response) {
    $api->response = $response;
    $thrown = false;
    try { $repository->getOrder(7, 9); } catch (RuntimeException $e) { $thrown = true; }
    check($thrown, 'Failures and cross-shop data must not become successful results.');
}
GlobalRegistry::set('user', new class { public function getIdShop() { return 7; } });
$controller = new FranchiseCapturedController($repository);
foreach (['2026-02-30', ['2026-09-07'], "2026-09-07\0"] as $badDate) {
    $_GET = ['date' => $badDate, 'shop_id' => 88];
    $before = count($api->calls);
    $controller->dashboard();
    check(count($api->calls) === $before, 'Reject invalid dates before API call.');
    check($controller->rendered['data']['errorKey'] === 'franchise_invalid_date', 'Visible date error.');
}
$_GET = ['date' => '2026-09-07', 'shop_id' => 88];
$api->response = ['success' => true, 'data' => ['date' => '2026-09-07', 'orders' => [], 'summary' => [], 'production' => [], 'delivery' => ['routes' => [], 'unassigned' => []]]];
$controller->dashboard();
check(end($api->calls) === '/panel/shops/7/franchise/dashboard?date=2026-09-07', 'Shop comes from session, never query.');
check($controller->rendered['data']['errorKey'] === null && $controller->rendered['data']['orders'] === [], 'Empty success is distinct from error.');
$api->response = ['success' => false, 'code' => 503];
$controller->dashboard();
check($controller->rendered['data']['errorKey'] === 'franchise_load_error', 'API outage visible.');
GlobalRegistry::set('user', null);
$before = count($api->calls);
$controller->completionSheet(9);
check(count($api->calls) === $before && http_response_code() === 403, 'Missing session prevents request.');

$templates = new Twig\Loader\FilesystemLoader($root . '/views');
$twig = new Twig\Environment(new Twig\Loader\ChainLoader([
    new Twig\Loader\ArrayLoader(['layouts/base.twig' => '{% block content %}{% endblock %}']), $templates,
]), ['autoescape' => 'html', 'strict_variables' => true]);
$referenceKeys = null;
foreach (['pl', 'en', 'fr', 'it', 'nl'] as $lang) {
    $translations = json_decode(file_get_contents($root . "/public/resources/lang/page/{$lang}/franchise.json"), true, 512, JSON_THROW_ON_ERROR);
    $referenceKeys ??= array_keys($translations);
    check(array_keys($translations) === $referenceKeys, 'Translation parity.');
    $vars = ['shopContext' => ['shop_name'=>'Test','is_supervisor'=>false,'context_version'=>1], 'translations' => $translations, 'root' => '/panel', 'lang_code' => $lang, 'errorKey' => null, 'csrf' => 'test-token'];
    $html = $twig->render('franchise/completion-sheet.twig', $vars + ['order' => $order]);
    check(!str_contains($html, '<script>client') && str_contains($html, '&lt;script&gt;client'), 'Escape customer HTML.');
    check(!str_contains($html, '<img src=x') && str_contains($html, '&lt;b&gt;Food'), 'Escape notes and products.');
    check(str_contains($html, '1.500') && str_contains($html, '750 g') && str_contains($html, 'HALF'), 'Preserve quantity, weight and portion.');
    check(str_contains($html, 'window.print()') && str_contains($html, 'date=2026-09-07'), 'Real printing and selected date backlink.');
    $tray = $order;
    $tray['products'][0]['composition_snapshot'] = [['id_product'=>55,'name'=>'Club','quantity'=>12]];
    $tray['products'][0]['options'] = [['name'=>'Club','value'=>'× 12']];
    $print = $twig->render('franchise/completion-sheet.twig', $vars + ['order' => $tray]);
    check(substr_count($print, 'Club: × 12') === 1, 'Print the composition on completion sheets.');
    $twig->render('franchise/preparation.twig', $vars + ['date' => '2026-09-07', 'orders' => [$order]]);
    $html = $twig->render('franchise/completion-sheet.twig', array_replace($vars, ['errorKey' => 'franchise_load_error', 'order' => null]));
    check(!str_contains($html, 'window.print()'), 'No printable action on failed load.');
}
$routes = file_get_contents($root . '/core/Routes/Franchise/FranchiseRoutes.php');
check(str_contains($routes, "'/client-orders/{id:\\d+}/preparation-status'") && str_contains($routes, "'redirectToHub'"), 'Canonical workflow and legacy redirect routes.');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
echo "PanelFranchisePreparationContractTest: OK\n";
