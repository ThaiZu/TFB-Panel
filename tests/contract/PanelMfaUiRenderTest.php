<?php
// Cross-repository UI contract test. Uses production Twig/templates and locale catalogs.
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/models/EmployeeModel.php';
$panel=dirname(__DIR__,2);$admin=dirname($panel).'/TFB-Admin';
$output=$argv[1] ?? '/tmp/panel-mfa-ui';if(!is_dir($output))mkdir($output,0700,true);
$results=[];$checks=0;
$shell='<!doctype html><html lang="{{ lang_code }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="{{ root }}/assets/css/bootstrap.css"><link rel="stylesheet" href="{{ root }}/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="{{ root }}/assets/css/franchise-ui/ui.css">{% block head %}{% endblock %}{% block page_styles %}{% endblock %}</head><body class="fb-ui"><main style="padding:24px">{% block page_heading %}{% endblock %}{% block content %}{% endblock %}</main><script>window.calls=[];window.alerts=[];window.api=async function(url,options){window.calls.push({url,...options});return {success:false,message:"Test rejection"}};window.Swal={fire:async function(value){window.alerts.push(value)}};</script>{% block scripts %}{% endblock %}</body></html>';
$shop=new class { public function getName(){return 'Shop <script>window.shopInjected=1</script>';}public function getRepresentativeName(){return $this->getName();}public function getId(){return 2;} };
$employee=new App\User\Models\EmployeeModel(['id'=>7,'id_shop'=>2,'name'=>'Anna','surname'=>'Test','display_name'=>'Anna <img src=x onerror=window.nameInjected=1>','phone'=>'+32470123456','phone_e164'=>'+32470123456','phone_issue'=>'ok','pin_set'=>true,'lang_code'=>'fr','soft_delete'=>0]);
foreach(['pl','en','fr','nl','it'] as $lang){
 foreach(['panel','admin'] as $app){
  $appRoot=$app==='panel'?$panel:$admin;
  $twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>$shell]),new Twig\Loader\FilesystemLoader($appRoot.'/views')]),['autoescape'=>'html','strict_variables'=>true]);
  $twig->addFunction(new Twig\TwigFunction('old',fn()=>''));
  $common=['root'=>'/'.$app,'shop'=>$shop,'lang_code'=>$lang,'shellAssetVersions'=>['operations'=>'test'],'employee'=>$employee,'workstations'=>[]];
  $cases=$app==='panel'?[
   'login'=>['template'=>'login/panel_auth.twig','vars'=>['pending'=>false,'mobile_login'=>false,'auth_error'=>null,'auth_notice'=>null,'auth_csrf'=>'fixture-csrf']],
   'otp'=>['template'=>'login/panel_auth.twig','vars'=>['pending'=>true,'mobile_login'=>true,'auth_error'=>'code_invalid','auth_notice'=>'sent','auth_csrf'=>'fixture-csrf']],
   'otp-timer'=>['template'=>'login/panel_auth.twig','vars'=>['pending'=>true,'pending_deadline'=>time()+120,'mobile_login'=>true,'auth_error'=>null,'auth_notice'=>'sent','auth_csrf'=>'fixture-csrf']],
   'otp-expired'=>['template'=>'login/panel_auth.twig','vars'=>['pending'=>true,'pending_deadline'=>time()-1,'mobile_login'=>true,'auth_error'=>null,'auth_notice'=>null,'auth_csrf'=>'fixture-csrf']],
   'new'=>['template'=>'employee/new.twig','vars'=>[]],
   'edit'=>['template'=>'employee/edit.twig','vars'=>[]],
  ]:[
   'access'=>['template'=>'franchise/shop/panel-access.twig','vars'=>['panel_loaded'=>true,'panel_saved'=>true,'panel_error'=>null,'panel_csrf'=>'fixture-csrf','panel_access'=>[
    'access'=>[['display_name'=>'Owner <script>window.ownerInjected=1</script>','phone'=>'+32470123456','is_active'=>1,'membership_id'=>20],['display_name'=>'Revoked','phone'=>'+32470123457','is_active'=>0,'membership_id'=>21]],
    'employees'=>[['id'=>8,'display_name'=>'Employee <img src=x onerror=window.employeeInjected=1>','phone_e164'=>'+32470123458']],
    'accounts'=>[['id'=>10,'phone'=>'+32470123458']]]]],
   'unavailable'=>['template'=>'franchise/shop/panel-access.twig','vars'=>['panel_loaded'=>false,'panel_saved'=>false,'panel_error'=>'PANEL_UNKNOWN_ERROR','panel_csrf'=>'fixture-csrf','panel_access'=>[]]],
   'empty'=>['template'=>'franchise/shop/panel-access.twig','vars'=>['panel_loaded'=>true,'panel_saved'=>false,'panel_error'=>null,'panel_csrf'=>'fixture-csrf','panel_access'=>['access'=>[],'employees'=>[],'accounts'=>[]]]],
  ];
  foreach($cases as $name=>$case){
   $catalog=$app==='admin'?'franchise':(in_array($name,['new','edit'],true)?'employee':'login');
   $translations=json_decode(file_get_contents($appRoot.'/public/resources/lang/page/'.$lang.'/'.$catalog.'.json'),true,512,JSON_THROW_ON_ERROR);
   if($name==='otp-expired') $translations['pa_code_expired']='Expired </script><script>window.expiredInjected=1</script>';
   try{
    $html=$twig->render($case['template'],$common+$case['vars']+['translations'=>$translations]);
    if(str_contains($html,'<script>window.shopInjected')||str_contains($html,'<script>window.ownerInjected')||str_contains($html,'<img src=x onerror=window.'))throw new RuntimeException('Unescaped hostile record data');
    if(preg_match('~value="(?:Correct-password-2026|0080|123456)"~',$html))throw new RuntimeException('Credential reflected');
    if($app==='panel'&&in_array($name,['new','edit'],true)&&preg_match('~name="(?:login|password)"~',$html))throw new RuntimeException('Legacy employee credentials still present');
    file_put_contents($output.'/'.$app.'-'.$lang.'-'.$name.'.html',$html);$checks++;$results[]=['case'=>$app.'-'.$lang.'-'.$name,'status'=>'PASS'];
   }catch(Throwable $e){$results[]=['case'=>$app.'-'.$lang.'-'.$name,'status'=>'FAIL','message'=>$e->getMessage()];}
  }
 }
}
// Exercise the actual Admin route collector, not a hand-maintained route mirror.
require_once $admin.'/core/Controller.php';
require_once $admin.'/controllers/Shop/PanelAccessController.php';
$routes=require $admin.'/core/Routes/Shop/ShopRoutes.php';
$dispatcher=FastRoute\simpleDispatcher($routes);
foreach(['GET'=>'index','POST'=>'save'] as $method=>$expected){
 $matched=$dispatcher->dispatch($method,'/shops/2/panel-access');
 if($matched[0]!==FastRoute\Dispatcher::FOUND || $matched[1]['controller']!==App\Admin\Controllers\Franchise\PanelAccessController::class || $matched[1]['method']!==$expected || array_values($matched[2])!==['2']) throw new RuntimeException('Admin panel access route not registered: '.$method);
 $checks++;
 $methodInfo=new ReflectionMethod($matched[1]['controller'],$expected);
 $parameterNames=array_map(fn($p)=>$p->getName(),$methodInfo->getParameters());
 $unknown=array_diff(array_keys($matched[2]),$parameterNames);
 if($unknown) $results[]=['case'=>'admin-route-'.$method,'status'=>'FAIL','message'=>'Actual App::loadController uses named call_user_func_array: route variables '.implode(',',array_keys($matched[2])).' mismatch action parameters '.implode(',',$parameterNames)];
 else {$results[]=['case'=>'admin-route-'.$method,'status'=>'PASS'];$checks++;}
}
if($dispatcher->dispatch('GET','/shops/not-an-id/panel-access')[0]!==FastRoute\Dispatcher::NOT_FOUND) throw new RuntimeException('Non-numeric shop accepted');$checks++;
file_put_contents($output.'/render-results.json',json_encode(['checks'=>$checks,'results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo json_encode(['checks'=>$checks,'failed'=>array_values(array_filter($results,fn($v)=>$v['status']==='FAIL'))],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
exit(count(array_filter($results,fn($v)=>$v['status']==='FAIL'))?1:0);
