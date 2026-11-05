<?php
declare(strict_types=1);
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__,2).'/public/vendor/autoload.php';
foreach (['core/ApiClient.php','core/Controller.php','core/GlobalRegistry.php','core/FranchiseCsrf.php','repositories/Production/ProductionRepository.php','services/Production/ProductionService.php','controllers/Production/ProductionController.php'] as $file) require_once dirname(__DIR__,2).'/'.$file;
require __DIR__.'/PanelShopProductionWorkspaceFixture.php';
use App\User\Core\ApiClient;
use App\User\Controllers\Production\ProductionController;
use App\User\Repositories\Production\ProductionRepository;
use App\User\Repositories\Production\ProductionValidationException;
use App\User\Services\Production\ProductionService;
final class WorkspaceApi extends ApiClient
{
    public array $calls=[]; public array $fixture; public ?array $override=null; public array $result=[];
    public function __construct() { $this->fixture=shopProductionWorkspaceFixture(); }
    public function get($endpoint,$decode_json=true) {
        $this->calls[]=['GET',$endpoint]; $key=basename(parse_url($endpoint,PHP_URL_PATH)); if ($key==='sales') $key='physical_return_sales';
        if ($key==='weekly-plan.pdf') return ['success'=>true,'code'=>200,'data'=>"%PDF-1.7\nfixture",'filename'=>'weekly-production-plan-2026-10-05.pdf'];
        if ($key==='workspace' && str_contains($endpoint,'/closing/workspace')) {
            $data=['date'=>'2026-10-05']+array_intersect_key($this->fixture,array_flip(['settings','readiness','closing','events']));
            return $this->override ?? ['success'=>true,'code'=>200,'data'=>$data];
        }
        if ($key==='workspace') {
            require_once dirname(__DIR__,3).'/api/app/Services/Production/ProductionTrackingWorkspaceService.php';
            $data=['date'=>'2026-10-05']+array_intersect_key($this->fixture,array_flip(['settings','readiness','plans','tracking','events','physical_return_sales']));
            $data['tracking']=\App\Api\Services\Production\ProductionTrackingWorkspaceService::compactHours($data['tracking']);
            return $this->override ?? ['success'=>true,'code'=>200,'data'=>$data];
        }
        $data=$this->fixture[$key];
        if ($key==='settings' && str_contains($endpoint,'scope=plan')) $data['catalog']['products']=[];
        if ($key==='resources' && str_contains($endpoint,'scope=plan')) {
            $data['config']=['ovens'=>[],'operators'=>[],'categories'=>[],'products'=>[]];
            $data['technology']=['paths'=>[],'steps'=>[],'batch_groups'=>[]];
        }
        return $this->override ?? ['success'=>true,'code'=>200,'data'=>$data];
    }
    public function put($endpoint,$data) { $this->calls[]=['PUT',$endpoint,$data]; return $this->override ?? ['success'=>true,'code'=>200,'data'=>$this->result]; }
    public function post($endpoint,$data,?int $timeoutMs=null) { $this->calls[]=['POST',$endpoint,$data]; return $this->override ?? ['success'=>true,'code'=>200,'data'=>$this->result]; }
}
final class WorkspaceCapture extends ProductionController { public array $rendered=[]; public function view($name,$data=[]) { $this->rendered=[$name,$data]; } }
$checks=0;
function workspaceCheck(bool $test,string $message): void { global $checks; $checks++; if (!$test) throw new RuntimeException($message); }
function workspaceReject(callable $action,int $status): void { try {$action();} catch (RuntimeException $e) {workspaceCheck($e->getCode()===$status,'Expected '.$status.' got '.$e->getCode()); return;} throw new RuntimeException('Expected rejection'); }
$api=new WorkspaceApi(); $repo=new ProductionRepository($api); $service=new ProductionService($repo); $controller=new WorkspaceCapture($service);
GlobalRegistry::set('user',new class { public function getIdShop(): int {return 7;} public function getId(): int {return 2;} });
foreach (['plan','tracking','closing','ovens'] as $page) {
    $api->calls=[]; $_GET=['page'=>$page,'date'=>'2026-10-05','shop'=>999]; http_response_code(200); $controller->index();
    workspaceCheck($controller->rendered[0]==='shop-production/workspace' && $controller->rendered[1]['loaded'],'Actual controller page '.$page);
    workspaceCheck($controller->rendered[1]['workspace']['settings']['shop_id']===7,'Session shop only');
    if ($page==='plan') workspaceCheck(str_contains($api->calls[0][1],'settings?scope=plan'),'Plan requests compact settings, not Parameters catalogue');
    elseif ($page==='tracking') workspaceCheck(count($api->calls)===1 && str_contains($api->calls[0][1],'tracking/workspace?date=2026-10-05'),'Tracking makes one coherent API read');
    elseif ($page==='closing') workspaceCheck(count($api->calls)===1 && str_contains($api->calls[0][1],'closing/workspace?date=2026-10-05'),'Closing makes one coherent API read');
    else workspaceCheck(str_contains($api->calls[0][1],'settings?scope=operational'),'Operational tabs omit Parameters sales metrics');
    if ($page==='plan') workspaceCheck(str_contains($api->calls[count($api->calls)-1][1],'resources?scope=plan'),'Plan requests only the resources revision');
    if ($page==='plan') workspaceCheck(count($api->calls)===4 && !array_filter($api->calls,static fn(array $call): bool => str_contains($call[1],'/forecast')),'Plan reuses the forecast embedded in the plan read');
    workspaceCheck(count($api->calls)<=($page==='tracking' ? 6 : 5) && count(array_filter($api->calls,fn($c)=>str_contains($c[1],'/shops/7/')))==count($api->calls),'Bounded aggregate reads: tracking includes approved paginated physical-sale evidence');
}
$aggregate=$repo->readTrackingWorkspace(7,'2026-10-05');
workspaceCheck($aggregate['tracking']['hourly_format']==='grid-v1','Panel keeps the compact transport until browser decoding');
$api->calls=[];$repo->readTrackingWorkspace(7,null);
workspaceCheck($api->calls[0][1]==='/panel/shops/7/production/tracking/workspace','Server chooses the date in the shop timezone without an extra settings request');
foreach (['shop','date','format','grid','decimal','cursor'] as $invalid) {
    $bad=$aggregate;
    if ($invalid==='shop') $bad['settings']['shop_id']=8;
    if ($invalid==='date') $bad['plans']['date']='2026-10-06';
    if ($invalid==='format') $bad['tracking']['hourly_format']='unknown';
    if ($invalid==='grid') $bad['tracking']['lines'][0]['hourly'][0][0]=999;
    if ($invalid==='decimal') $bad['tracking']['lines'][0]['hourly'][0][1]=1.25;
    if ($invalid==='cursor') $bad['physical_return_sales']['next_cursor']=9007199254740993;
    $api->override=['success'=>true,'data'=>$bad];workspaceReject(fn()=>$repo->readTrackingWorkspace(7,'2026-10-05'),502);
}
$api->override=null;
$api->calls=[];$aggregate=$service->workspace(7,'closing',null);
workspaceCheck($api->calls===[['GET','/panel/shops/7/production/closing/workspace']],'Closing default date requires one API call');
workspaceCheck($aggregate===['date'=>'2026-10-05']+array_intersect_key($api->fixture,array_flip(['settings','readiness','closing','events'])),'Closing retains all existing DTOs');
foreach (['settings','readiness','closing','events','date','calendar','revision','cursor','boundary','missing'] as $invalid) {
    $bad=$aggregate;
    if (in_array($invalid,['settings','readiness','closing','events'],true)) $bad[$invalid]['shop_id']=8;
    if ($invalid==='date') $bad['closing']['date']='2026-10-06';
    if ($invalid==='calendar') $bad['date']='2026-02-31';
    if ($invalid==='revision') $bad['closing']['day_revision']='6';
    if ($invalid==='cursor') $bad['events']['next_cursor']=9007199254740993;
    if ($invalid==='boundary') $bad['closing']['lines'][0]['later_count_boundary']=['id_count'=>9007199254740993];
    if ($invalid==='missing') unset($bad['events']);
    $api->override=['success'=>true,'data'=>$bad];workspaceReject(fn()=>$repo->readClosingWorkspace(7,'2026-10-05'),502);
}
$api->override=null;
workspaceReject(fn()=>$service->workspace(7,'closing','2026-02-31'),422);
workspaceReject(fn()=>$repo->readClosingWorkspace(0,null),403);
$api->calls=[];$weekly=$service->weeklyPlanPdf(7,'2026-10-05');
workspaceCheck($weekly['filename']==='weekly-production-plan-2026-10-05.pdf' && str_starts_with($weekly['pdf'],'%PDF-') && $api->calls[0]===['GET','/panel/shops/7/production/weekly-plan.pdf?date=2026-10-05'],'Weekly PDF remains a binary, shop-scoped API proxy');
foreach (['2026-02-31','2026-1-01','2026-10-05&shop=9',[],null] as $date) if ($date!==null) workspaceReject(fn()=>$service->events(7,$date,null),422);
workspaceReject(fn()=>$service->events(7,'2026-10-05',9007199254740993),422);
$api->calls=[]; $service->events(7,'2026-10-05','9007199254740993'); workspaceCheck(str_contains($api->calls[0][1],'cursor=9007199254740993'),'Cursor preserved without numeric coercion');
$fixture=$api->fixture; $receipt=$fixture['plans']['receipts'][0];
$trackingReference=shopProductionTrackingReferenceFixture();
workspaceCheck(array_column($trackingReference['tracking']['lines'],'id_product')===[101,102,103],'Reference tracking fixture has one product for each shelf-life class');
workspaceCheck(array_column($trackingReference['plans']['cycles'],'key')===['morning','afternoon'],'Reference tracking fixture has pending and completed cycles');
workspaceCheck(count($trackingReference['tracking']['lines'][0]['hourly'])===3 && $trackingReference['tracking']['lines'][0]['hourly'][0]['kind']==='actual' && $trackingReference['tracking']['lines'][0]['hourly'][2]['kind']==='projected','Reference tracking fixture preserves actual and projected hours');
$cases=[
 ['sale-retry',null,null,['date'=>'2026-10-05','expected_day_revision'=>6],['shop_id'=>7,'date'=>'2026-10-05','applied'=>3,'new_movements'=>1,'shared_movements'=>1,'excluded'=>1,'skipped'=>[['id_event'=>'9007199254741010','id_product'=>101,'code'=>'INSUFFICIENT_STOCK']],'remaining'=>1,'day_revision'=>9,'day_status'=>'reconciliation_required'],'POST','sales/retry'],
 ['plan',null,'2026-10-05',['expected_revision'=>4,'expected_settings_revision'=>2,'expected_resources_revision'=>3,'source_digest'=>'sha256:fixture','cycles'=>[['key'=>'c1','lines'=>[['id_product'=>101,'planned_quantity'=>'12.0000']]]]],$fixture['plans'],'PUT','plans?date=2026-10-05'],
 ['recalculate','9007199254740993',null,['expected_revision'=>4,'expected_settings_revision'=>2,'expected_resources_revision'=>3],$fixture['plans'],'POST','plans/9007199254740993/recalculate'],
 ['regenerate','9007199254740993',null,['expected_revision'=>4,'expected_settings_revision'=>2,'expected_resources_revision'=>3,'confirm_replace'=>true],$fixture['plans'],'POST','plans/9007199254740993/regenerate'],
 ['receipt',null,null,['date'=>'2026-10-05','id_plan'=>'9007199254740993','id_cycle_line'=>'9007199254740994','expected_revision'=>4,'expected_day_revision'=>6,'id_product'=>101,'quantity'=>'2.0000','received_at'=>'2026-10-05T06:00:00Z','expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996'],['id_receipt'=>$receipt['id'],'id_plan'=>$receipt['id_plan'],'stock_after'=>'4.1250','plan_revision'=>5,'day_revision'=>7],'POST','receipts'],
 ['cycle-receipt',null,null,['date'=>'2026-10-05','id_plan'=>'9007199254740993','id_cycle'=>'9007199254741000','expected_revision'=>4,'expected_day_revision'=>6,'received_at'=>'2026-10-05T06:00:00Z','lines'=>[['id_cycle_line'=>'9007199254740994','id_product'=>101,'quantity'=>'2.0000','expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996']]],['shop_id'=>7,'date'=>'2026-10-05','id_plan'=>'9007199254740993','id_cycle'=>'9007199254741000','plan_revision'=>5,'day_revision'=>7,'receipts'=>[['id_receipt'=>$receipt['id'],'id_cycle_line'=>$receipt['id_cycle_line'],'id_product'=>101,'quantity'=>'2.0000','receipt'=>$receipt,'inventory'=>['id_product'=>101,'id_product_movement'=>'9007199254740996','stock_before'=>'2.1250','stock_after'=>'4.1250','last_movement_id'=>'9007199254740996']]],'warnings'=>[]],'POST','receipts/cycle'],
 ['receipt-correction',$receipt['id'],null,['reason'=>'Count correction','expected_revision'=>4,'expected_day_revision'=>6,'expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996','corrected_quantity'=>'1.0000'],['id_receipt'=>$receipt['id'],'id_plan'=>$receipt['id_plan'],'plan_revision'=>5,'day_revision'=>7,'receipt'=>$receipt,'inventory'=>null,'warnings'=>[]],'POST','receipts/'.$receipt['id'].'/corrections'],
 ['assignment',$receipt['id'],null,['expected_revision'=>4,'expected_day_revision'=>6,'id_cycle_line'=>'9007199254740994'],['id_receipt'=>$receipt['id'],'id_plan'=>$receipt['id_plan'],'plan_revision'=>5,'day_revision'=>7,'receipt'=>$receipt,'inventory'=>null,'warnings'=>[]],'POST','receipts/'.$receipt['id'].'/assignment'],
 ['waste',null,null,['date'=>'2026-10-05','expected_day_revision'=>6,'lines'=>[['id_product'=>101,'quantity'=>'0.1250','reason'=>'damage','expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996']],'comment'=>null],['id_document'=>'9007199254741009','day_revision'=>7,'lines'=>[]],'POST','waste'],
 ['closing',null,null,['date'=>'2026-10-05','expected_day_revision'=>6,'lines'=>[['id_product'=>101,'expected_stock'=>'2.1250','expected_last_movement_id'=>'9007199254740996','counted_quantity'=>'2.1250','keep_quantity'=>'2.0000','new_waste_quantity'=>'0.1250','reason'=>'damage']],'comment'=>null],$fixture['closing'],'POST','closing'],
 ['closing-correction','9007199254741011',null,['reason'=>'Late event','expected_day_revision'=>6,'expected_closing_revision'=>1,'lines'=>[],'event_resolutions'=>[['id_event'=>'9007199254741010','count_included_event'=>true]]],$fixture['closing'],'POST','closing/9007199254741011/corrections'],
 ['schedule',null,'2026-10-05',['expected_revision'=>2,'expected_plan_revision'=>4,'expected_resources_revision'=>3],$fixture['schedule'],'PUT','schedule?date=2026-10-05'],
 ['simulate',null,null,['date'=>'2026-10-05','id_plan'=>'9007199254740993','expected_plan_revision'=>4,'plan'=>null,'resources'=>null],array_replace($fixture['schedule'],['persisted'=>false]),'POST','simulate'],
];
foreach ($cases as [$operation,$id,$date,$body,$result,$verb,$suffix]) {
    if (in_array($operation,['receipt','receipt-correction','assignment'],true)) {
        $inventory=['id_product'=>101,'id_product_movement'=>'9007199254740996','stock_before'=>'2.1250','stock_after'=>'4.1250','last_movement_id'=>'9007199254740996'];
        $result=array_replace($result,['shop_id'=>7,'date'=>'2026-10-05','receipt'=>$receipt,'warnings'=>[],'inventory'=>$operation==='assignment' ? null : $inventory]);
        if ($operation!=='assignment') $result=array_replace($result,$inventory,['id_cycle_line'=>$receipt['id_cycle_line'],'quantity'=>'2.0000','received_at'=>$receipt['received_at'],'actor'=>$receipt['actor']]);
    }
    if ($operation!=='simulate') $body=['request_id'=>'stable-'.$operation]+$body;
    $api->calls=[]; $api->result=$result+['replayed'=>false];
    $service->command(7,$operation,$body,$id,$date); $service->command(7,$operation,$body,$id,$date);
    workspaceCheck($api->calls[0]===[$verb,'/panel/shops/7/production/'.$suffix,$body],'Exact real transport '.$operation);
    workspaceCheck($api->calls[0]===$api->calls[1],'Immutable retry '.$operation);
    foreach (['shop_id','actor','id_device','id_employee'] as $key) workspaceReject(fn()=>$service->command(7,$operation,$body+[$key=>9],$id,$date),422);
    unset($_SERVER['HTTP_X_CSRF_TOKEN']); $method=match($operation){'sale-retry'=>'retrySales','plan'=>'savePlan','regenerate'=>'regenerate','receipt'=>'receipt','cycle-receipt'=>'cycleReceipt','receipt-correction'=>'correctReceipt','assignment'=>'assignReceipt','waste'=>'waste','closing'=>'closeDay','closing-correction'=>'correctClosing','simulate'=>'simulate','schedule'=>'saveSchedule',default=>'recalculate'};
    $before=count($api->calls); ob_start(); $id===null ? $controller->$method() : $controller->$method($id); $response=json_decode(ob_get_clean(),true);
    workspaceCheck(http_response_code()===403 && $response['success']===false && count($api->calls)===$before,'Actual CSRF gate '.$operation);
}
$api->override=['success'=>false,'code'=>422,'description'=>'PRODUCTION_INPUT_INVALID','errors'=>['expected_resources_revision'=>'Invalid or missing value']];
try {
    $service->command(7,'recalculate',['request_id'=>'validation-recalculate','expected_revision'=>4,'expected_settings_revision'=>2,'expected_resources_revision'=>3],'9007199254740993',null);
    throw new RuntimeException('Expected production validation details');
} catch (ProductionValidationException $error) {
    workspaceCheck($error->validationErrors===['expected_resources_revision'=>'Invalid or missing value'],'Command validation retains the safe erroneous field for the panel');
}
$api->override=null;
$retryBody=['request_id'=>'retry-test','date'=>'2026-10-05','expected_day_revision'=>6];
$retryResult=['shop_id'=>7,'date'=>'2026-10-05','applied'=>3,'new_movements'=>1,'shared_movements'=>1,'excluded'=>1,'skipped'=>[],'remaining'=>1,'day_revision'=>9,'day_status'=>'reconciliation_required','replayed'=>false];
foreach ([['shop_id'=>8],['date'=>'2026-10-06'],['applied'=>4],['new_movements'=>'1'],['day_status'=>'closed'],['skipped'=>[['id_event'=>9007199254741010,'id_product'=>101,'code'=>'INSUFFICIENT_STOCK']]]] as $change) {
    $api->override=['success'=>true,'data'=>array_replace($retryResult,$change)];
    workspaceReject(fn()=>$service->command(7,'sale-retry',$retryBody),502);
}
$api->override=['success'=>true,'data'=>['replayed'=>false]]; workspaceReject(fn()=>$service->command(7,'assignment',['request_id'=>'x','expected_revision'=>1,'expected_day_revision'=>1,'id_cycle_line'=>'1'],'1'),502);
foreach ([401,403,404,409,422,500,503] as $code) { $api->override=['success'=>false,'code'=>$code,'data'=>['description'=>'UNALLOCATED_PRODUCTION_REQUIRES_ASSIGNMENT']]; workspaceReject(fn()=>$repo->readDay(7,'plans','2026-10-05'),$code); }
$api->override=['success'=>true,'data'=>array_replace($fixture['plans'],['id'=>9007199254740993])]; workspaceReject(fn()=>$repo->readDay(7,'plans','2026-10-05'),502);
$api->override=['success'=>true,'data'=>array_replace($fixture['events'],['next_cursor'=>9007199254740993])]; workspaceReject(fn()=>$repo->readDay(7,'events','2026-10-05'),502);
$dispatcher=FastRoute\simpleDispatcher(require dirname(__DIR__,2).'/core/Routes/Production/ShopProductionRoutes.php');
foreach (['sales/retry','plans','receipts','receipts/cycle','waste','closing','simulate','schedule','plans/9007199254740993/recalculate','plans/9007199254740993/regenerate','receipts/9007199254740995/corrections','receipts/9007199254740995/assignment','closing/9007199254741000/corrections'] as $path) workspaceCheck($dispatcher->dispatch('POST','/production/'.$path)[0]===FastRoute\Dispatcher::FOUND,'Real proxy route '.$path);
workspaceCheck($dispatcher->dispatch('GET','/production/weekly-plan.pdf')[0]===FastRoute\Dispatcher::FOUND,'Weekly PDF proxy route');
workspaceCheck($dispatcher->dispatch('GET','/production/events')[0]===FastRoute\Dispatcher::FOUND,'Event read route');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy(); echo "PASS $checks checks: actual production workspace transport/controller/CSRF/FastRoute, mocked ApiClient, no DB\n";
