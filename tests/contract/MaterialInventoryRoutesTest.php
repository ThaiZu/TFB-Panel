<?php
require dirname(__DIR__, 2) . '/public/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/core/PanelDashboard.php';
require_once dirname(__DIR__, 2) . '/services/ShopDashboard/ShopDashboardScreen.php';
require_once dirname(__DIR__, 2) . '/controllers/Material/InventoryController.php';
use App\User\Controllers\Material\InventoryController;
use App\User\Services\MaterialInventoryService;
use App\User\Services\UnitService;
use Symfony\Component\HttpFoundation\Request;

function checkInventory($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$dispatcher = FastRoute\simpleDispatcher(require dirname(__DIR__, 2) . '/core/Routes/routes.php');
foreach ([['GET', '/materials/inventory', 'overview'], ['GET', '/Inventory/material', 'legacyOverview'], ['PATCH', '/ajax/materials/inventory/7/minimum', 'updateMinimum'], ['PATCH', '/ajax/materials/inventory/erase', 'eraseInventory']] as [$verb, $url, $method]) {
    $match = $dispatcher->dispatch($verb, $url);
    checkInventory($match[0] === FastRoute\Dispatcher::FOUND && $match[1]['controller'] === InventoryController::class && $match[1]['method'] === $method, "Routing $url");
}
checkInventory($dispatcher->dispatch('GET', '/ajax/materials/inventory/7/minimum')[0] === FastRoute\Dispatcher::METHOD_NOT_ALLOWED, 'GET cannot change a minimum');
class InventoryServiceFixture extends MaterialInventoryService {
    public array $changes = [];
    public function __construct() {}
    public function getStockLevelsSplittedByCategory() { return [['id_category'=>2,'materials'=>[]]]; }
    public function patch($id, $data) { $this->changes[] = [$id,$data]; return ['success'=>true,'code'=>200]; }
}
class InventoryUnitFixture extends UnitService {
    public function __construct() {}
    public function getAll() { return []; }
}
class InventoryControllerFixture extends InventoryController {
    public array $rendered = [];
    public function __construct() {}
    public function view($name, $data = []) { $this->rendered = [$name,$data]; }
}
$service = new InventoryServiceFixture();$controller = new InventoryControllerFixture();
foreach (['inventoryService'=>$service,'unitService'=>new InventoryUnitFixture()] as $name=>$value) {
    $property = new ReflectionProperty(InventoryController::class, $name);$property->setAccessible(true);$property->setValue($controller,$value);
}
$controller->overview();
checkInventory($controller->rendered === ['inventory/inventory',['rows'=>[['id_category'=>2,'materials'=>[]]],'units'=>[]]], 'Overview passes data from existing services');
try {
    foreach (['{broken', '{}', '{"minimum_quantity_per_day":-1}', '{"minimum_quantity_per_day":"invalid"}'] as $body) {
        Request::setFactory(fn()=>new Request([],[],[],[],[],[], $body));
        checkInventory($controller->updateMinimum(7)->getStatusCode() === 422 && count($service->changes) === 0, 'Bad request must not write');
    }
    foreach ([0, 2.5] as $quantity) {
        Request::setFactory(fn()=>new Request([],[],[],[],[],[],json_encode(['id_material'=>99,'minimum_quantity_per_day'=>$quantity])));
        $response=$controller->updateMinimum(7);
        checkInventory($response->getStatusCode() === 200 && end($service->changes) === [7,['id_material'=>7,'minimum_quantity_per_day'=>(float)$quantity]], 'Route ID must be authoritative and fractions/zero preserved');
    }
} finally { Request::setFactory(null); }
if (!defined('ROOT')) define('ROOT','/panel');
checkInventory($controller->legacyOverview()->getTargetUrl() === '/panel/materials/inventory','Legacy bookmark redirects');
echo "PASS: material inventory routes, validation, overview, minimum updates and redirect\n";
