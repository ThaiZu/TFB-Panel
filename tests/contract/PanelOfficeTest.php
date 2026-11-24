<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/repositories/Office/OfficeRepository.php';
require_once dirname(__DIR__,2).'/services/Office/OfficeService.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Office\OfficeRepository;
use App\User\Services\Office\OfficeService;
$checks=0;
$check=function(bool $ok,string $message) use (&$checks):void {if(!$ok)throw new RuntimeException($message);$checks++;};
$api=new class extends ApiClient {
 public array $calls=[];public array $response=['success'=>true,'data'=>[]];
 public function __construct(){}
 public function get($path,$decode_json=true){$this->calls[]=[$path,'GET'];return $this->response;}
 public function post($path,$data,?int $timeoutMs=null){$this->calls[]=[$path,'POST',$data];return $this->response;}
 public function patch($path,$data){$this->calls[]=[$path,'PATCH',$data];return $this->response;}
 public function put($path,$data){$this->calls[]=[$path,'PUT',$data];return $this->response;}
 public function delete($path){$this->calls[]=[$path,'DELETE'];return $this->response;}
};
$service=new OfficeService(new OfficeRepository($api));
$service->read(2,'');$service->read(2,'/options');$service->read(2,'/webshop-url');$service->read(2,'/7');$service->read(2,'/7/invite');$service->read(2,'/7/delivery-settings');
$check($api->calls[1][0]==='/panel/shops/2/offices/options','Offer product options use the shop-level office endpoint');
$service->write(2,'POST','',['name'=>'HQ','id_shop'=>999,'shop_id'=>999,'id_employee'=>88,'_csrf'=>'secret']);
$check($api->calls[6][0]==='/panel/shops/2/offices','Session shop controls API scope');
$check($api->calls[6][2]===['name'=>'HQ'],'Do not forward actor, shop or CSRF claims');
foreach(['../shops/3/offices','/7/../../orders','/0','/7?shop=3','/7/private','/7/offers/1/products/x'] as $path){try{$service->read(2,$path);throw new Exception('Bad path accepted');}catch(RuntimeException $e){$check($e->getCode()===422,'Reject unsafe read path');}}
foreach([['POST','/7/settings'],['PUT','/7'],['DELETE',''],['PATCH','/7/vouchers/1'],['PATCH','/7/members/1'],['PATCH','/7/unknown/1'],['POST','/7/offers/2']] as [$method,$path]){try{$service->write(2,$method,$path,[]);throw new Exception('Bad operation accepted');}catch(RuntimeException $e){$check($e->getCode()===422,'Reject unsupported operation');}}
try{$service->read(0,'');throw new Exception('Missing shop accepted');}catch(RuntimeException $e){$check($e->getCode()===403,'Missing shop denied');}
foreach([['POST','/7/sites'],['PATCH','/7/sites/10'],['POST','/7/invite'],['DELETE','/7/invite'],['PUT','/7/delivery-settings'],['PUT','/7/catalog'],['PUT','/7/settings'],['POST','/7/offers'],['PUT','/7/offers/1/products'],['DELETE','/7/members/5'],['DELETE','/7/offers/3']] as [$method,$path]){$service->write(2,$method,$path,[]);$check(end($api->calls)[0]==='/panel/shops/2/offices'.$path,'Known API operation');}
$service->read(2,'/geo/autocomplete',['query'=>'Rue & <x>','country'=>'BE','lang'=>'pl','shop'=>999]);
$check(end($api->calls)[0]==='/panel/shops/2/offices/geo/autocomplete?query=Rue%20%26%20%3Cx%3E&country=BE&lang=pl','Geo query encoded and scope claims discarded');
try{$service->read(2,'/geo/place',['id'=>['invalid']]);throw new Exception('Array geo query accepted');}catch(RuntimeException $error){$check($error->getCode()===422,'Array geo input rejected');}
foreach(['/onboard','/vies','/7/staff'] as $path){$service->write(2,'POST',$path,['name'=>'Example']);$check(end($api->calls)[0]==='/panel/shops/2/offices'.$path,'Onboarding resource forwarded');}
$service->read(2,'/7/print-batches',['before'=>'9007199254740993','shop_id'=>99]);
$check(end($api->calls)[0]==='/panel/shops/2/offices/7/print-batches?before=9007199254740993','History preserves large cursor and discards shop overrides');
try{$service->read(2,'/7/print-batches',['before'=>['1']]);throw new Exception('Array cursor accepted');}catch(RuntimeException $e){$check($e->getCode()===422,'Reject invalid history cursor');}
try{$service->write(2,'PUT','/webshop-url',['webshop_base_url'=>'https://example.test']);throw new Exception('Panel can still write webshop URL');}catch(RuntimeException $error){$check($error->getCode()===422,'Webshop URL is read-only in Panel');}
$api->response=['success'=>false,'code'=>409];try{$service->read(2,'/7');throw new Exception('Failure swallowed');}catch(RuntimeException $e){$check($e->getCode()===409,'Preserve API conflict');}
$loader=new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/base.twig'=>'<!doctype html><html lang="{{ lang_code }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/panel/assets/css/bootstrap.css"><link rel="stylesheet" href="/panel/assets/vendors/choices.js/choices.min.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/tokens.css"><link rel="stylesheet" href="/panel/assets/css/franchise-ui/ui.css">{% block head %}{% endblock %}</head><body class="fb-ui fb-offices" style="padding:20px">{% block page_heading %}{% endblock %}{% block content %}{% endblock %}<script src="/panel/assets/vendors/choices.js/choices.min.js"></script>{% block scripts %}{% endblock %}</body></html>']),new Twig\Loader\FilesystemLoader(dirname(__DIR__,2).'/views')]);
$twig=new Twig\Environment($loader,['autoescape'=>'html','strict_variables'=>true]);
$dispatcher=FastRoute\simpleDispatcher(function(FastRoute\RouteCollector $r) {(require dirname(__DIR__,2).'/core/Routes/Office/OfficeRoutes.php')($r);});
foreach([['GET','/offices','index'],['GET','/offices/7/offers','offers'],['PUT','/ajax/offices/7/catalog','data'],['GET','/ajax/offices/options','data'],['POST','/ajax/offices/18/brochure','brochure'],['GET','/ajax/offices/18/print-batches/9007199254740993/pdf','savedPrint']] as [$method,$uri,$action]) {
 $result=$dispatcher->dispatch($method,$uri);$check($result[0]===FastRoute\Dispatcher::FOUND && $result[1]['method']===$action,'Real route resolves');
}
$check($dispatcher->dispatch('GET','/offices/7/document')[0]===FastRoute\Dispatcher::NOT_FOUND,'Legacy document publication removed');
$baseline=null;
foreach(['pl','en','fr','nl','it'] as $lang){
 $translations=json_decode(file_get_contents(dirname(__DIR__,2).'/public/resources/lang/page/'.$lang.'/offices.json'),true,512,JSON_THROW_ON_ERROR);
 $keys=array_keys($translations);sort($keys);if($baseline===null)$baseline=$keys;$check($keys===$baseline,'Complete translations '.$lang);
 $html=$twig->render('offices/index.twig',['translations'=>$translations,'lang_code'=>$lang,'root'=>'/panel','csrf'=>'test-csrf','currency_symbol'=>'€','asset_version'=>'test','style_version'=>'test']);
 $check(str_contains($html,$translations['title']),'Translated heading '.$lang);
 $check(!str_contains($html,'undefined'),'No unresolved field '.$lang);
 $check(!str_contains($html,'data-office-workspace'),'No obsolete office workspace '.$lang);
 $offersHtml=$twig->render('offices/offers.twig',['translations'=>$translations,'lang_code'=>$lang,'root'=>'/panel','office_id'=>7,'csrf'=>'test-csrf','currency_symbol'=>'€','offers_version'=>'test','offers_style_version'=>'test']);
 $check(str_contains($offersHtml,'data-office-offers'),'Office offers screen '.$lang);
 if($lang==='pl')file_put_contents('/tmp/panel-office-offers-fixture.html',$offersHtml);
 if($lang==='pl')file_put_contents('/tmp/panel-offices-fixture.html',$html);
}
echo "Panel offices: $checks checks PASS\n";
