<?php
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../core/GlobalRegistry.php';
require_once __DIR__.'/../../controllers/Product/SaleDiagnosticController.php';
$root=dirname(__DIR__,2);$checks=0;$check=function($ok,$msg)use(&$checks){if(!$ok)throw new RuntimeException($msg);$checks++;};
$api=new class extends App\User\Core\ApiClient{public array $calls=[];public bool $fail=false;public function __construct(){}public function get($endpoint,$decode_json=true){$this->calls[]=$endpoint;return $this->fail?['success'=>false,'code'=>503]:['success'=>true,'data'=>['shop'=>['id'=>7],'products'=>[]]];}};
GlobalRegistry::set('user',new class{function getIdShop(){return 7;}});$_GET=['shop_id'=>999];$controller=new App\User\Controllers\Product\SaleDiagnosticController($api);
$r=$controller->detail(3);$check($r->getStatusCode()===200&&end($api->calls)==='/shops/7/products/3/sale-diagnostics','Shop comes from authenticated user');
$api->fail=true;$check($controller->detail(3)->getStatusCode()===503,'Failure remains unknown');$before=count($api->calls);GlobalRegistry::set('user',null);$check($controller->detail(3)->getStatusCode()===403&&count($api->calls)===$before,'Missing user makes no API call');
$twig=new Twig\Environment(new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/franchise_ui.twig'=>'{% block page_heading %}{% endblock %}{% block content %}{% endblock %}{% block scripts %}{% endblock %}']),new Twig\Loader\FilesystemLoader($root.'/views')]),['autoescape'=>'html','strict_variables'=>true]);
$codes=['PRODUCT_ACTIVE','ORDINARY_PRODUCT','CATEGORY_EXISTS','CATEGORY_GROUP_ASSIGNED','CATEGORY_ASSIGNED','SHOP_SALE_ENABLED','ACTIVE_PERIOD','SHOP_STATE_PRESENT','PRICE_CONFIGURED','INVENTORY_INITIALIZED','STOCK_POSITIVE'];
foreach(['pl','en','fr','nl','it'] as $lang){$t=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/product-sale-diagnostics.json'),true,512,JSON_THROW_ON_ERROR);foreach($t as $value)$check(is_string($value)&&$value!=='','Nonempty translation');foreach($codes as $code){$check(isset($t['sd_check_'.$code],$t['sd_action_'.$code]),'Reason translated');}
 $data=['shop'=>['id'=>7,'name'=>'Shop <b>A</b>'],'date'=>'2026-11-18','timezone'=>'Europe/Brussels','generated_at'=>'2026-11-18T10:00:00+01:00','products'=>[['id'=>1,'name'=>'Bread <script>unsafe()</script>','category_name'=>'Bread','available'=>false,'reasons'=>['PRODUCT_ACTIVE','ACTIVE_PERIOD']],['id'=>2,'name'=>'Cake','category_name'=>null,'available'=>true,'reasons'=>[]]]];
 $vars=['root'=>'/panel','translations'=>$t,'diagnostics'=>$data];$html=$twig->render('product-sale-diagnostics/index.twig',$vars);$check(!str_contains($html,'<script>unsafe()</script>')&&str_contains($html,'&lt;script&gt;'),'Escape product names');$check(str_contains($html,'data-available="available"')&&str_contains($html,'data-available="unavailable"'),'Both statuses');
 $failure=$twig->render('product-sale-diagnostics/index.twig',array_replace($vars,['diagnostics'=>null]));$check(!str_contains($failure,'data-sd-row')&&str_contains($failure,$t['sd_load_error']),'Failed source is not false unavailability');
 if($lang==='en')file_put_contents(getenv('SALE_DIAGNOSTIC_FIXTURE')?:'/tmp/sale-diagnostic.html',$html);
}
$dispatcher=FastRoute\simpleDispatcher(require $root.'/core/Routes/Product/SaleDiagnosticRoutes.php');foreach([['GET','/products/sale-diagnostics'],['GET','/ajax/products/3/sale-diagnostics']] as [$method,$path])$check($dispatcher->dispatch($method,$path)[0]===FastRoute\Dispatcher::FOUND,'Explicit route');
echo "PASS: $checks diagnostic shop-scope/proxy, routes, five-locale rendering and error-state checks\n";
