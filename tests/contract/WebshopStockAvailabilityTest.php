<?php
declare(strict_types=1);

use App\User\Core\ApiClient;
use App\User\Repositories\Product\{StockRepository, WebshopStockRepository};
use App\User\Repositories\Webshop\SettingsRepository;
use App\User\Services\Product\WebshopStockService;

$root = dirname(__DIR__, 2);
require $root . '/public/vendor/autoload.php';
require_once $root . '/repositories/Product/WebshopStockRepository.php';
require_once $root . '/services/Product/WebshopStockService.php';

$api = new class extends ApiClient {
    public ?array $catalogue = [];
    public function __construct() {}
    public function get($endpoint, $decode_json = true)
    {
        if ($endpoint === '/panel/shops/3/inventory') {
            return ['success'=>true, 'data'=>array_map(static fn(int $id) => [
                'id_product'=>$id, 'name'=>'Product '.$id, 'in_stock'=>6,
                'inventory_initialized_at'=>'2026-01-01', 'reserved_quantity'=>1,
            ], range(1, 6))];
        }
        if ($endpoint !== '/panel/shops/3/webshop-products') throw new LogicException($endpoint);
        if ($this->catalogue === null) return ['success'=>false, 'code'=>404];
        return ['success'=>true, 'data'=>['products'=>$this->catalogue]];
    }
};
$service = new WebshopStockService(new StockRepository($api), new SettingsRepository($api), new WebshopStockRepository($api));
$api->catalogue = [
    ['id_product'=>1, 'is_mandatory_assortment'=>true, 'shop'=>['webshop_active'=>false]],
    ['id_product'=>2, 'network'=>['webshop_active'=>false], 'shop'=>['webshop_active'=>true]],
    ['id_product'=>3, 'is_mandatory_assortment'=>true, 'shop'=>['office_delivery'=>false]],
    ['id_product'=>4, 'network'=>['click_and_collect'=>false]],
    ['id_product'=>5, 'network'=>['office_delivery'=>false], 'shop'=>['click_and_collect'=>false]],
];
$view = $service->overview(3);
if (array_column($view['rows'], 'id') !== [3, 4]) throw new LogicException('Only products available to the customer');
if (array_column($view['rows'], 'channels') !== [
    ['collect'=>true, 'delivery'=>false], ['collect'=>false, 'delivery'=>true],
]) throw new LogicException('Network and local modes must both allow the sale');
if ($view['counts']['reserved'] !== '2' || $view['counts']['live'] !== 2) throw new LogicException('Counts exclude hidden products');
$api->catalogue = [];
if ($service->overview(3)['rows'] !== []) throw new LogicException('An empty catalogue is authoritative');
$api->catalogue = null;
$legacy = $service->overview(3);
if ($legacy['channels'] || count($legacy['rows']) !== 6) throw new LogicException('Keep the legacy inventory fallback for a missing route');
echo "PASS WebShop stock availability, channels, counts and legacy fallback\n";
