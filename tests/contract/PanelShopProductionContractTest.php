<?php
declare(strict_types=1);
session_save_path(sys_get_temp_dir());
require_once dirname(__DIR__,2).'/public/vendor/autoload.php';
foreach (['core/ApiClient.php','core/Controller.php','core/GlobalRegistry.php','core/FranchiseCsrf.php','repositories/Production/ProductionRepository.php','services/Production/ProductionService.php','controllers/Production/ProductionController.php'] as $file) require_once dirname(__DIR__,2).'/'.$file;
require __DIR__.'/PanelShopProductionFixture.php';

use App\User\Core\ApiClient;
use App\User\Controllers\Production\ProductionController;
use App\User\Repositories\Production\ProductionRepository;
use App\User\Repositories\Production\ProductionValidationException;
use App\User\Services\Production\ProductionService;

class ShopProductionFakeApi extends ApiClient
{
    public array $calls=[]; public array $fixtures=[]; public ?array $override=null;
    public function __construct() { $this->fixtures=shopProductionFixture(); }
    public function get($endpoint,$decode_json=true) { $this->calls[]=['GET',$endpoint]; return $this->override ?? ['success'=>true,'code'=>200,'data'=>$this->fixtures[basename($endpoint)]]; }
    public function put($endpoint,$data) { $this->calls[]=['PUT',$endpoint,$data]; return $this->override ?? ['success'=>true,'code'=>200,'data'=>$this->fixtures[basename($endpoint)]]; }
}
class ShopProductionCapture extends ProductionController
{
    public array $rendered=[];
    public function view($name,$data=[]) { $this->rendered=['name'=>$name,'data'=>$data]; }
}
$checks=0;
function spCheck(bool $value,string $message): void { global $checks; $checks++; if (!$value) throw new RuntimeException($message); }
function spReject(callable $action,int $status): void { try { $action(); } catch (RuntimeException $e) { spCheck($e->getCode()===$status,'Expected status '.$status); return; } throw new RuntimeException('Expected rejection'); }
$api=new ShopProductionFakeApi(); $repository=new ProductionRepository($api); $service=new ProductionService($repository); $controller=new ShopProductionCapture($service);
$data=$service->get(7);
spCheck($data===['settings'=>$api->fixtures['settings'],'resources'=>null],'Parameters retain settings without unused resources');
spCheck($api->calls===[['GET','/panel/shops/7/production/settings']],'Parameters make one API read without resources');
$command=['request_id'=>'original-command-1','expected_revision'=>2,'config'=>$data['settings']['config']];
$service->save(7,'settings',$command); $service->save(7,'settings',$command);
spCheck($api->calls[1]===$api->calls[2] && $api->calls[1][2]===$command,'Retry payload decimal strings preserved');
foreach (['shop_id','actor','id_auth_user','id_panel_employee','id_device','id_employee'] as $key) spReject(fn()=>$service->save(7,'settings',$command+[$key=>99]),422);
foreach ([[],null,'bad',array_replace($command,['expected_revision'=>'2']),array_replace($command,['request_id'=>'bad id'])] as $bad) spReject(fn()=>$service->save(7,'settings',$bad),422);
spReject(fn()=>$service->get(0),403);
spReject(fn()=>$repository->read(7,'activation'),403);
foreach ([401,403,404,409,422,500,503,0] as $status) { $api->override=['success'=>false,'code'=>$status,'description'=>'SECRET SQL']; spReject(fn()=>$repository->read(7,'settings'),$status ?: 502); }
$api->override=['success'=>false,'code'=>422,'description'=>'PRODUCTION_INPUT_INVALID','errors'=>['cycles'=>'Shares must total 100','unsafe field'=>'ignore']];
try { $repository->save(7,'settings',$command); throw new RuntimeException('Validation details lost'); }
catch (ProductionValidationException $error) { spCheck($error->validationErrors===['cycles'=>'Shares must total 100'],'Only safe validation details cross the panel boundary'); }
foreach ([null,[],array_replace($data['settings'],['shop_id'=>8]),array_replace($data['settings'],['revision'=>'2']),array_replace($data['settings'],['config'=>[]])] as $bad) { $api->override=['success'=>true,'data'=>$bad]; spReject(fn()=>$repository->read(7,'settings'),502); }
$api->override=null;
GlobalRegistry::set('user',new class { public function getIdShop() { return 7; } });
$_GET=['page'=>'params','shop'=>999]; http_response_code(200); $controller->index();
spCheck($controller->rendered['data']['loaded'] && $controller->rendered['data']['settings']['shop_id']===7,'Scope only session, real parent load');
foreach (['resources','unknown',[]] as $page) { $_GET=['page'=>$page]; $before=count($api->calls); $controller->index(); spCheck(http_response_code()===404 && count($api->calls)===$before,'Unknown pages explicit404, no fallback'); }
$_GET=['page'=>'params']; $api->override=['success'=>false,'code'=>503]; $controller->index();
spCheck(!$controller->rendered['data']['loaded'] && $controller->rendered['data']['errorKey']==='unavailable','Outage not empty success');
$api->override=null; unset($_SERVER['HTTP_X_CSRF_TOKEN']); $before=count($api->calls); ob_start(); $controller->saveSettings(); $error=json_decode(ob_get_clean(),true);
spCheck(http_response_code()===403 && $error===['success'=>false,'reason'=>'access'] && count($api->calls)===$before,'Actual CSRF rejection before input or transport');
GlobalRegistry::set('user',null); $controller->index();
spCheck(http_response_code()===403 && !$controller->rendered['data']['loaded'],'Missing session prevents read');
$dispatcher=FastRoute\simpleDispatcher(require dirname(__DIR__,2).'/core/Routes/Production/ShopProductionRoutes.php');
foreach ([['GET','/production','index'],['POST','/production/settings','saveSettings'],['POST','/production/resources','saveResources']] as [$method,$path,$action]) { $match=$dispatcher->dispatch($method,$path); spCheck($match[0]===FastRoute\Dispatcher::FOUND && $match[1]['method']===$action,'Actual route dispatcher'); }
spCheck($dispatcher->dispatch('PUT','/production/resources')[0]===FastRoute\Dispatcher::METHOD_NOT_ALLOWED,'No unintended method');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy(); echo "PASS $checks checks: actual repository/service/controller/FastRoute, mocked ApiClient only; no DB\n";
