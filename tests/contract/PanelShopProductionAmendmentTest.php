<?php
declare(strict_types=1);
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__,2).'/public/vendor/autoload.php';
foreach (['core/ApiClient.php','core/Controller.php','core/GlobalRegistry.php','core/FranchiseCsrf.php','repositories/Production/ProductionRepository.php','services/Production/ProductionService.php','controllers/Production/ProductionController.php'] as $file) require_once dirname(__DIR__,2).'/'.$file;
require __DIR__.'/PanelShopProductionWorkspaceFixture.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Production\ProductionRepository;
use App\User\Services\Production\ProductionService;
use App\User\Controllers\Production\ProductionController;
final class AmendmentApi extends ApiClient {
    public array $calls=[];public array $response=[];
    public function __construct() {}
    public function get($endpoint,$decode_json=true) {$this->calls[]=['GET',$endpoint];return $this->response;}
    public function post($endpoint,$data,?int $timeoutMs=null) {$this->calls[]=['POST',$endpoint,$data];return $this->response;}
}
$checks=0;
function amendmentCheck(bool $ok,string $message):void {global $checks;$checks++;if(!$ok)throw new RuntimeException($message);}
function amendmentReject(callable $fn,int $status):void {try{$fn();}catch(RuntimeException $e){amendmentCheck($e->getCode()===$status,'Expected '.$status.' got '.$e->getCode());return;}throw new RuntimeException('Missing rejection');}
$api=new AmendmentApi();$repo=new ProductionRepository($api);$service=new ProductionService($repo);$fixture=shopProductionWorkspaceFixture();
$sale=['sale_movement_id'=>'9007199254741099','id_product'=>101,'occurred_at'=>'2026-10-05T05:20:00Z','issued_quantity'=>'2.0000','returned_quantity'=>'0.1250','remaining_quantity'=>'1.8750'];
$source=['shop_id'=>7,'date'=>'2026-10-05','sales'=>[$sale],'next_cursor'=>'9007199254741199'];
$api->response=['success'=>true,'data'=>$source];
amendmentCheck($service->returnSales(7,'2026-10-05','9007199254740993')===$source,'Canonical source preserved');
amendmentCheck($api->calls[0]===['GET','/panel/shops/7/production/physical-returns/sales?date=2026-10-05&limit=100&cursor=9007199254740993'],'Bounded scoped source query with exact BIGINT');
foreach ([9007199254740993,'01','0',[],true] as $cursor) amendmentReject(fn()=>$service->returnSales(7,'2026-10-05',$cursor),422);
amendmentReject(fn()=>$service->returnSales(7,'2026-02-30',null),422);
foreach ([array_replace($source,['shop_id'=>8]),array_replace($source,['date'=>'2026-10-04']),array_replace($source,['next_cursor'=>9007199254741199]),array_replace($source,['sales'=>[$sale,$sale]]),array_replace($source,['sales'=>[array_replace($sale,['sale_movement_id'=>9007199254741099])]]),array_replace($source,['sales'=>[array_replace($sale,['remaining_quantity'=>'0.0000'])]]),array_replace($source,['sales'=>[array_replace($sale,['issued_quantity'=>2])]]),array_replace($source,['sales'=>[array_replace($sale,['occurred_at'=>'2026-10-05T05:20:00+02:00'])]])] as $bad) {
    $api->response=['success'=>true,'data'=>$bad];amendmentReject(fn()=>$service->returnSales(7,'2026-10-05',null),502);
}
$actor=$fixture['plans']['receipts'][0]['actor'];
foreach (['resalable','discarded'] as $disposition) {
    $body=['request_id'=>'immutable-return-'.$disposition,'date'=>'2026-10-05','expected_day_revision'=>6,'sale_movement_id'=>$sale['sale_movement_id'],'quantity'=>'0.1250','disposition'=>$disposition,'reason'=>'Physical goods verified','expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996'];
    $result=['shop_id'=>7,'date'=>$body['date'],'sale_movement_id'=>$body['sale_movement_id'],'quantity'=>$body['quantity'],'disposition'=>$disposition,'reason'=>$body['reason'],'actor'=>$actor,'day_revision'=>7,'inventory'=>['id_product'=>101,'id_product_movement'=>'9007199254741222','stock_before'=>'2.1250','stock_after'=>$disposition==='resalable'?'2.2500':'2.1250','last_movement_id'=>'9007199254741222'],'replayed'=>false];
    $api->response=['success'=>true,'data'=>$result];$api->calls=[];
    amendmentCheck($service->command(7,'physical-return',$body)===$result,'Typed '.$disposition.' physical result untouched');
    $service->command(7,'physical-return',$body);amendmentCheck($api->calls[0]===$api->calls[1] && $api->calls[0]===['POST','/panel/shops/7/production/physical-returns',$body],'Exact source-key/precondition retry');
    foreach(['shop_id','actor','id_device','refund_amount'] as $field) amendmentReject(fn()=>$service->command(7,'physical-return',$body+[$field=>9]),422);
    $api->response=['success'=>true,'data'=>array_replace($result,['sale_movement_id'=>'9007199254741299'])];amendmentReject(fn()=>$service->command(7,'physical-return',$body),502);
    $api->response=['success'=>true,'data'=>array_replace($result,['inventory'=>null])];amendmentReject(fn()=>$service->command(7,'physical-return',$body),502);
}
$boundary=['id_count'=>'9007199254741333','counted_at'=>'2026-10-06T04:00:00Z','confirmed_at'=>'2026-10-06T04:01:00Z'];
$closing=$fixture['closing'];$closing['lines'][0]['later_count_boundary']=$boundary;$api->response=['success'=>true,'data'=>$closing];
amendmentCheck($repo->readDay(7,'closing','2026-10-05')===$closing,'Trusted later count returned unmodified');
foreach ([array_replace($boundary,['id_count'=>9007199254741333]),array_replace($boundary,['confirmed_at'=>null]),array_replace($boundary,['counted_at'=>'2026-10-06T04:00:00+02:00'])] as $bad) {
    $badClosing=$closing;$badClosing['lines'][0]['later_count_boundary']=$bad;$api->response=['success'=>true,'data'=>$badClosing];amendmentReject(fn()=>$repo->readDay(7,'closing','2026-10-05'),502);
}
$close=['request_id'=>'close-with-explicit-evidence','date'=>'2026-10-05','expected_day_revision'=>6,'lines'=>[],'comment'=>null,'execution_exceptions'=>[['id_cycle_line'=>'9007199254740994','id_product'=>101,'reason'=>'Shop closing early']],'event_resolutions'=>[['id_event'=>'9007199254741010','count_included_event'=>true]]];
$api->response=['success'=>true,'data'=>$fixture['closing']+['replayed'=>false]];$api->calls=[];$service->command(7,'closing',$close);
amendmentCheck($api->calls[0]===['POST','/panel/shops/7/production/closing',$close],'First closing forwards explicit exceptions/events without defaults');
$correction=['request_id'=>'closing-change','reason'=>'Physical audit','expected_day_revision'=>6,'expected_closing_revision'=>1,'lines'=>[['id_product'=>101,'corrected_counted_quantity'=>'2.1250','corrected_keep_quantity'=>'2.0000','corrected_new_waste_quantity'=>'0.1250','waste_reason'=>'damage','later_count_resolution'=>['id_count'=>'9007199254741333','count_included_change'=>false]]],'event_resolutions'=>[]];
$service->command(7,'closing-correction',$correction,'9007199254741444');amendmentCheck($api->calls[1][2]===$correction,'Later-count ID and explicit boolean preserved');
GlobalRegistry::set('user',new class {public function getIdShop():int{return 7;}public function getId():int{return 2;}});$controller=new ProductionController($service);
unset($_SERVER['HTTP_X_CSRF_TOKEN']);$before=count($api->calls);ob_start();$controller->physicalReturn();$reply=json_decode(ob_get_clean(),true);
amendmentCheck(http_response_code()===403 && $reply['success']===false && count($api->calls)===$before,'Real controller CSRF fails before source transport');
$api->response=['success'=>true,'data'=>$source];$_GET=['date'=>'2026-10-05','shop'=>999,'cursor'=>'9007199254740993'];ob_start();$controller->returnSales();$reply=json_decode(ob_get_clean(),true);
amendmentCheck($reply['data']===$source && str_contains($api->calls[array_key_last($api->calls)][1],'/shops/7/'),'Read controller only session shop');
$dispatcher=FastRoute\simpleDispatcher(require dirname(__DIR__,2).'/core/Routes/Production/ShopProductionRoutes.php');
amendmentCheck($dispatcher->dispatch('POST','/production/physical-returns')[0]===FastRoute\Dispatcher::FOUND,'Physical return POST route');
amendmentCheck($dispatcher->dispatch('GET','/production/physical-returns/sales')[0]===FastRoute\Dispatcher::FOUND,'Physical SALE evidence GET route');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy();echo "PASS $checks amendment transport/controller checks, mocked ApiClient only; no DB\n";
