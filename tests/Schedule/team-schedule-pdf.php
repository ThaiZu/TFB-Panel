<?php
ob_start();
require getenv('TFB_PANEL_TEST_AUTOLOAD')?:__DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../repositories/Employee/TeamManagementRepository.php';
require_once __DIR__.'/../../services/Employee/TeamResponsibilityMap.php';
require_once __DIR__.'/../../services/Employee/TeamManagementService.php';
require_once __DIR__.'/../../controllers/Employee/TeamManagementController.php';
use App\User\Repositories\Employee\TeamManagementRepository;
use App\User\Services\Employee\{TeamManagementService,TeamResponsibilityMap};
use App\User\Controllers\Employee\TeamManagementController;
class SchedulePdfApi extends App\User\Core\ApiClient {
 public array $calls=[];
 public function __construct(){}
 public function get($endpoint,$decode_json=true){$this->calls[]=[$endpoint,$decode_json];return ['success'=>true,'data'=>'%PDF-fixture'];}
}
function check($ok,$label){if(!$ok)throw new RuntimeException($label);echo "PASS $label\n";}
$api=new SchedulePdfApi();$team=new TeamManagementService(new TeamManagementRepository($api),new TeamResponsibilityMap());
$reflection=new ReflectionClass(TeamManagementController::class);$controller=$reflection->newInstanceWithoutConstructor();$p=$reflection->getProperty('team');$p->setAccessible(true);$p->setValue($controller,$team);
GlobalRegistry::set('user',new class {function getIdShop(){return 12;}});
foreach(['7','14'] as $days)foreach(['shop','departments'] as $layout){$_GET=['start_date'=>'2026-10-26','days'=>$days,'layout'=>$layout,'shop'=>99];$response=$controller->schedulePdf();check($response->getStatusCode()===200&&$response->getContent()==='%PDF-fixture','binary response');check(end($api->calls)===['/shops/12/schedule/document?start_date=2026-10-26&days='.$days.'&layout='.$layout,false],'session shop only and chosen options forwarded');}
$_GET['days']=[];check($controller->schedulePdf()->getStatusCode()===422,'reject array parameter');
GlobalRegistry::set('user',null);$_GET=['start_date'=>'2026-10-26','days'=>'7','layout'=>'shop'];check($controller->schedulePdf()->getStatusCode()===403,'deny missing shop context');
$root=dirname(__DIR__,2);$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/operations.twig'=>'<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">{% block head %}{% endblock %}</head><body>{% block content %}{% endblock %}{% block scripts %}{% endblock %}</body></html>']),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html']);
foreach(['pl','en','fr','nl','it'] as $lang){$copy=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/schedule.json'),true);$html=$twig->render('franchise/schedule.twig',['translations'=>$copy,'team_tab'=>'schedule','root'=>'/panel','user'=>['idShop'=>12]]);check(str_contains($html,'</style>'),'export CSS does not become a Twig comment');check(str_contains($html,'id="schedule-pdf-export"')&&str_contains($html,$copy['print_download']),'export toolbar renders '.$lang);if($lang==='pl'&&getenv('SCHEDULE_PANEL_OUTPUT'))file_put_contents(getenv('SCHEDULE_PANEL_OUTPUT'),$html);}
