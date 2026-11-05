<?php
// Offline fake transport; optional dependency root supports isolated worktrees.
session_save_path(sys_get_temp_dir());
$root=dirname(__DIR__,2);
$support=getenv('PANEL_TEST_SUPPORT_ROOT')?:$root;
require_once $support.'/public/vendor/autoload.php';
foreach (['core/ApiClient.php','core/Controller.php','core/GlobalRegistry.php','core/FranchiseCsrf.php'] as $file) { require_once $support.'/'.$file; }
require_once $root.'/repositories/Franchise/CampaignRepository.php';
require_once $root.'/controllers/Franchise/CampaignController.php';
if (!defined('ROOT')) { define('ROOT','/panel'); }
function campaignCheck(bool $ok,string $message): void { if (!$ok) { throw new RuntimeException($message); } }
class CampaignFakeApi extends \App\User\Core\ApiClient
{
    public array $writes=[];
    public array $reads=[];
    public array $response=['success'=>true,'data'=>['id'=>9,'version'=>2]];
    public array $readResponse=['success'=>true,'data'=>['campaigns'=>[]]];
    public function __construct() {}
    public function get($endpoint,$decode_json=true) {
        $this->reads[]=$endpoint;
        if (str_ends_with($endpoint,'/builder')) return ['success'=>true,'data'=>['definition'=>json_decode(file_get_contents(dirname(__DIR__,3).'/api/resources/franchise-campaign-builder.json'),true),'references'=>[]]];
        if (preg_match('~/([0-9]+)$~',$endpoint,$match)) {
            foreach ($this->readResponse['data']['campaigns']??[] as $row) if ((int)$row['id']===(int)$match[1]) return ['success'=>true,'data'=>['campaign'=>$row,'monitor'=>null,'leads'=>[]]];
            return ['success'=>false,'code'=>404];
        }
        return $this->readResponse;
    }
    public function post($endpoint,$data, ?int $timeoutMs = null) { $this->writes[]=[$endpoint,$data]; return $this->response; }
}
class CampaignTestController extends \App\User\Controllers\Franchise\CampaignController
{
    public array $rendered=[];
    public string $viewName="";
    public function view($name,$data=[]) { $this->rendered=$data; $this->viewName=$name; }
}
$api=new CampaignFakeApi();
$repo=new \App\User\Repositories\Franchise\CampaignRepository($api);
$controller=new CampaignTestController($repo);
GlobalRegistry::set('user',new class { public function getIdShop() { return 7; } });
$csrf=\App\User\Core\FranchiseCsrf::token();
$_POST=['_csrf'=>'wrong','id'=>'9','version'=>'1','name'=>'<script>name</script>'];
$controller->save();
campaignCheck($api->writes===[] && http_response_code()===403,'CSRF blocks writes');
$_POST=['_csrf'=>$csrf,'id'=>'9','version'=>'1','name'=>'<script>name</script>','description'=>'Text','client_target'=>'b2b','status'=>'draft','starts_on'=>'','ends_on'=>'','id_shop'=>'999','scope'=>'global'];
$controller->save();
campaignCheck(http_response_code()===303,'Success redirect');
campaignCheck($api->writes[0][0]==='/panel/shops/7/franchise/campaigns','Trusted shop URL');
campaignCheck(!array_key_exists('scope',$api->writes[0][1]) && !array_key_exists('id_shop',$api->writes[0][1]) && !array_key_exists('_csrf',$api->writes[0][1]),'Payload whitelist');
foreach ([409=>'conflict',413=>'invalid',422=>'invalid',403=>'access',500=>'error'] as $code=>$error) {
    $api->response=['success'=>false,'code'=>$code]; $controller->save();
    campaignCheck($controller->rendered['error']===$error,'Error shown');
    campaignCheck(http_response_code()===($code===500?502:$code),'HTTP error status preserved');
    campaignCheck($controller->rendered['submitted']['version']==='1' && $controller->rendered['submitted']['name']==='<script>name</script>','Unsaved values/version preserved');
}
foreach ([[],['id'=>9],['id'=>0,'version'=>2],['id'=>9,'version'=>[]],['id'=>true,'version'=>1]] as $malformed) {
    $api->response=['success'=>true,'data'=>$malformed]; $controller->save();
    campaignCheck(http_response_code()===502 && $controller->rendered['error']==='error','Malformed success must not redirect');
    campaignCheck($controller->rendered['submitted']['version']==='1','Malformed success preserves input');
}
foreach ([[],['campaigns'=>null],['campaigns'=>'invalid']] as $malformed) {
    $api->readResponse=['success'=>true,'data'=>$malformed]; $controller->index();
    campaignCheck(http_response_code()===502 && !$controller->rendered['loaded'],'Malformed list is not an empty result');
}
$api->readResponse=['success'=>true,'data'=>['campaigns'=>[]]];
$before=count($api->writes); $_POST['name']=['bad']; $controller->save();
campaignCheck(count($api->writes)===$before && http_response_code()===422,'Array field rejected');
$_POST['name']='Name'; GlobalRegistry::set('user',null); $controller->save();
campaignCheck(count($api->writes)===$before && http_response_code()===403,'Missing shop rejected');
GlobalRegistry::set('user',new class { public function getIdShop() { return 7; } });
$_GET=[];
$row=['id'=>9,'id_shop'=>7,'name'=>'<script>x</script>','description'=>'<b>x</b>','client_target'=>'b2b','status'=>'draft','starts_on'=>null,'ends_on'=>null,'version'=>4];
$api->readResponse=['success'=>true,'data'=>['campaigns'=>[$row]]];
$controller->create();
campaignCheck($controller->viewName==='franchise_campaign/form' && $controller->rendered['item']['id']===0 && $controller->rendered['canEdit'],'New campaign wizard');
$controller->show(9);
campaignCheck($controller->viewName==='franchise_campaign/detail' && $controller->rendered['item']['id']===9,'Campaign detail');
$controller->edit(9);
campaignCheck($controller->viewName==='franchise_campaign/form' && $controller->rendered['canEdit'],'Editable campaign wizard');
campaignCheck($controller->rendered['definition']['fields']['create_crm_leads']['hidden']===true,'Retired CRM generation control is hidden');
$controller->show(999);
campaignCheck(http_response_code()===404 && $controller->rendered['item']===null,'Unknown campaign returns 404');
$twig=new \Twig\Environment(new \Twig\Loader\ArrayLoader([
    'index'=>file_get_contents($root.'/views/franchise_campaign/index.twig'),
    'detail'=>file_get_contents($root.'/views/franchise_campaign/detail.twig'),
    'form'=>file_get_contents($root.'/views/franchise_campaign/form.twig'),
    'layouts/franchise_ui.twig'=>file_get_contents($root.'/views/layouts/franchise_ui.twig'),
    'layouts/base.twig'=>'{% block content %}{% endblock %}',
]),['strict_variables'=>true,'autoescape'=>'html']);
// New actions keep the same CSRF boundary, including read-only analysis via POST.
$before=count($api->writes);
foreach (['image','analysis'] as $action) {
    $_POST=['_csrf'=>'wrong','image'=>'x','brief_json'=>'{}','version'=>'1'];
    ob_start();$action==='analysis'?$controller->analysis():$controller->$action(9);ob_end_clean();
    campaignCheck(count($api->writes)===$before && http_response_code()===403,'CSRF protects '.$action);
}
$api->response=['success'=>true,'data'=>['id'=>9,'version'=>5]];
$_SERVER['HTTP_ACCEPT']='application/json';
$_POST=['_csrf'=>$csrf,'id'=>'9','version'=>'4','name'=>'Campaign','description'=>'','client_target'=>'b2b','status'=>'planned','starts_on'=>'2026-09-01','ends_on'=>'2026-09-30','brief_json'=>'{"type_code":"acquisition","create_crm_leads":true}'];
ob_start();$controller->save();$json=json_decode(ob_get_clean(),true);
campaignCheck($json['success'] && $json['data']['version']===5,'Wizard receives the new version');
campaignCheck(!isset($api->writes[array_key_last($api->writes)][1]['generate_leads']),'Progress save does not generate leads');
$_POST['_finalize']='1';ob_start();$controller->save();ob_end_clean();
campaignCheck(!isset($api->writes[array_key_last($api->writes)][1]['generate_leads']),'Finalization does not create retired CRM cards');
campaignCheck($api->writes[array_key_last($api->writes)][1]['brief']['create_crm_leads']===true,'Existing campaign brief is preserved');
unset($_SERVER['HTTP_ACCEPT']);
$definition=json_decode(file_get_contents(dirname($root).'/api/resources/franchise-campaign-builder.json'),true);
$keys=null;
foreach (['pl','en','fr','it','nl'] as $lang) {
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/franchise_campaign.json'),true,512,JSON_THROW_ON_ERROR);
    $current=array_keys($translations); sort($current);
    if ($keys!==null) campaignCheck($keys===$current,'Translation parity'); $keys=$current;
    $data=['root'=>'/panel','campaignBase'=>'/panel/franchise/campaigns','isAdmin'=>false,'shop'=>7,'translations'=>$translations,'loaded'=>true,'error'=>null,'submitted'=>[],'csrf'=>'token','campaigns'=>[$row], 'filters'=>['q'=>'','status'=>'','target'=>'','scope'=>''],'item'=>$row,'canEdit'=>true,'definition'=>$definition,'references'=>[],'monitor'=>null,'leads'=>[]];
    foreach (['index','detail','form'] as $screen) {
        $html=$twig->render($screen,$data);
        campaignCheck(!str_contains($html,'<script>') && !str_contains($html,'<b>x</b>'),'Escaping on '.$screen);
        campaignCheck(!str_contains($html,'name="id_shop"'),'No owner selector');
        campaignCheck(!str_contains($html,'/franchise/crm'),'No links to retired CRM');
    }
    $html=$twig->render('index',$data);
    campaignCheck(str_contains($html,'/panel/franchise/campaigns/9/edit'),'Draft resumes wizard');
    campaignCheck(!str_contains($html,'name="_csrf"'),'List contains no editing forms');
    $data['filters']['q']='no matching campaign';
    campaignCheck(!str_contains($twig->render('index',$data),'fb-campaign-tile'),'Search filters cards');
    $data['filters']['q']=''; $data['filters']['status']='live';
    campaignCheck(!str_contains($twig->render('index',$data),'fb-campaign-tile'),'Status filters cards');
    $data['error']='conflict'; $data['item']=array_replace($row,['version'=>'1','name'=>'Unsaved']);
    $html=$twig->render('form',$data);
    campaignCheck(substr_count($html,'name="_csrf"')===1,'Wizard protected by CSRF');
    campaignCheck(str_contains($html,'name="version" value="1"') && str_contains($html,'value="Unsaved"'),'Conflict keeps submitted version and input');
    foreach (['index','detail','form'] as $screen) $twig->render($screen,array_replace($data,['loaded'=>false,'campaigns'=>[],'item'=>null,'canEdit'=>false,'error'=>'access']));
}
$api->readResponse=['success'=>true,'data'=>['campaigns'=>[array_replace($row,['id_shop'=>null])]]];
$controller->edit(9);
campaignCheck(http_response_code()===403 && !$controller->rendered['canEdit'] && $controller->viewName==='franchise_campaign/detail','Global campaign cannot be edited in panel');
$api->readResponse=['success'=>true,'data'=>['campaigns'=>[$row]]];
$api->response=['success'=>false,'code'=>409];
$_POST=['_csrf'=>$csrf,'id'=>'9','version'=>'1','name'=>'Unsaved'];
$controller->save();
campaignCheck($controller->rendered['item']['version']==='1' && $controller->rendered['item']['name']==='Unsaved','Controller retains submitted version on conflict');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
$dispatcher=\FastRoute\simpleDispatcher(function (\FastRoute\RouteCollector $r) use ($root) {
    foreach (glob($root.'/core/Routes/*/*Routes.php') as $file) (require $file)($r);
});
foreach (['GET'=>'index','POST'=>'save'] as $method=>$handler) {
    $route=$dispatcher->dispatch($method,'/franchise/campaigns');
    campaignCheck($route[0]===\FastRoute\Dispatcher::FOUND && $route[1]['method']===$handler,'Integrated campaign routing');
}
foreach (['/new'=>'create','/9'=>'show','/9/edit'=>'edit'] as $suffix=>$handler) {
    $match=$dispatcher->dispatch('GET','/franchise/campaigns'.$suffix);
    campaignCheck($match[0]===\FastRoute\Dispatcher::FOUND && $match[1]['method']===$handler,'Campaign flow routing: '.$suffix);
}
foreach (['GET','POST'] as $method) {
    foreach (['/franchise/crm','/franchise/crm/cards/9','/franchise/crm/cards/9/attachments/1','/franchise/campaigns/9/leads'] as $path) {
        campaignCheck($dispatcher->dispatch($method,$path)[0]===\FastRoute\Dispatcher::NOT_FOUND,'Retired CRM action has no route: '.$method.' '.$path);
    }
}
echo "PanelFranchiseCampaignContractTest: OK\n";
