<?php
require dirname(__DIR__, 2).'/public/vendor/autoload.php';
foreach(['core/PanelDashboard.php','core/GlobalRegistry.php','services/ShopDashboard/ShopDashboardScreen.php'] as $file)require_once dirname(__DIR__,2).'/'.$file;
require_once dirname(__DIR__, 2).'/controllers/Statistics/SalesStatisticsController.php';
use App\User\Controllers\Statistics\SalesStatisticsController;
use App\User\Services\SalesStatisticsService;
$checks=0;$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$dispatcher=FastRoute\simpleDispatcher(require dirname(__DIR__,2).'/core/Routes/routes.php');
$routes=['/statistics/sales'=>'index','/Statistic/sales'=>'legacy'];
foreach(['products','comparison','employees','hourly','summary'] as $method)$routes['/ajax/statistics/sales/2026-11-09/'.$method]=$method;
foreach(['getProductGroupSalesStats'=>'products','getGeneralSalesStats'=>'comparison','getEmployeeSalesStats'=>'employees','getHourlyDistribution'=>'hourly','getDailySummaryComparation'=>'summary'] as $old=>$method)$routes['/Statistic/'.$old.'/2026-11-09']=$method;
foreach($routes as $path=>$method){$r=$dispatcher->dispatch('GET',$path);$check($r[0]===FastRoute\Dispatcher::FOUND&&$r[1]===['controller'=>SalesStatisticsController::class,'method'=>$method],'Route '.$path);$check($dispatcher->dispatch('POST',$path)[0]===FastRoute\Dispatcher::METHOD_NOT_ALLOWED,'Read only '.$path);}
class StatisticsFixtureService extends SalesStatisticsService {
 public array $calls=[];
 public function __construct(){}
 public function getByProductGroupsSplitted($date,string $grouping='product'){$this->calls[]=[$date,$grouping];return [['group_name'=>'Bread','elements'=>[]]];}
 public function getDailyComparison($date){$this->calls[]=[$date];return [['day_date'=>$date]];}
 public function getEmployeeStats($date){$this->calls[]=[$date];return [['display_name'=>'Jane']];}
 public function getHourlyDistribution($date){$this->calls[]=[$date];return [['hour_from'=>'09:00:00']];}
 public function getDailySummary($date){$this->calls[]=[$date];return ['date'=>$date,'profit'=>null,'cost_complete'=>false];}
}
class StatisticsFixtureController extends SalesStatisticsController {
 public array $rendered=[];
 public function view($name,$data=[]){$this->rendered=[$name,$data];}
}
$service=new StatisticsFixtureService();$controller=(new ReflectionClass(StatisticsFixtureController::class))->newInstanceWithoutConstructor();(new ReflectionProperty(SalesStatisticsController::class,'statistics'))->setValue($controller,$service);
foreach(['products','comparison','employees','hourly','summary'] as $method){$_GET=[];$r=$controller->$method('2026-11-09');$check($r->getStatusCode()===200&&is_array(json_decode($r->getContent(),true)),'JSON shape '.$method);$check($r->headers->hasCacheControlDirective('no-store'),'No shared cache '.$method);$count=count($service->calls);$check($controller->$method('2026-02-30')->getStatusCode()===422&&count($service->calls)===$count,'Invalid date never reaches API '.$method);}
$_GET=['grouping'=>'portion'];$controller->products('2026-11-09');$check(end($service->calls)===['2026-11-09','portion'],'Portion grouping preserved');
$_GET=['grouping'=>['portion']];$check($controller->products('2026-11-09')->getStatusCode()===422,'Reject invalid grouping');
$_GET=[];$result=json_decode($controller->summary('2026-01-05')->getContent(),true);$check($result[0]['date']==='2025-12-29'&&$result[1]['date']==='2026-01-05','Previous week crosses year boundary');$check($result[0]['profit']===null&&$result[0]['cost_complete']===false,'Incomplete economics preserved');
$_GET=['date'=>'2026-11-09'];$controller->index();$check($controller->rendered[0]==='statistic/sales'&&$controller->rendered[1]['action']===null&&$controller->rendered[1]['selected_date']==='2026-11-09'&&preg_match('/^[a-f0-9]{12}$/',$controller->rendered[1]['dashboard_version']),'View contract retained');
$_GET=['date'=>['2026-11-09']];$check($controller->index()->getStatusCode()===422,'Reject array date');
if(!defined('ROOT'))define('ROOT','/panel');$_GET=['url'=>'Statistic/sales','date'=>'2026-11-09','grouping'=>'portion'];$check($controller->legacy()->getTargetUrl()==='/panel/statistics/sales?date=2026-11-09&grouping=portion','Legacy redirect keeps date and query');
$_GET=['url'=>'Statistic/sales'];$check($controller->legacy()->getTargetUrl()==='/panel/statistics/sales','Internal rewrite parameter cannot cause redirect loop');
echo "PASS: $checks sales statistics routing and controller checks\n";
