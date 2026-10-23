<?php
require dirname(__DIR__,2).'/public/vendor/autoload.php';
use App\User\Repositories\Product\StockRepository;
use App\User\Services\Product\StockService;
use App\User\Core\ApiClient;

$checks=0;
$check=function(bool $ok,string $message) use (&$checks): void {if(!$ok)throw new RuntimeException($message);$checks++;};
$api=new class extends ApiClient {
 public array $calls=[];
 public function __construct(){}
 public function get($endpoint,$decode_json=true){$this->calls[]=$endpoint;return ['success'=>true,'data'=>[]];}
 public function post($endpoint,$data,?int $timeoutMs=null){$this->calls[]=[$endpoint,$data];return ['success'=>true];}
};
$service=new StockService(new StockRepository($api));
$data=['in_stock'=>'12.25','expected_in_stock'=>'999','inventory_tracking_enabled'=>true,'expected_initialized_at'=>null,'expected_movement_id'=>'9007199254740993','idempotency_key'=>'stock-form-test-001','id_shop'=>999,'id_employee'=>99];
$service->save(7,1,$data);
$check($api->calls[0][0]==='/panel/shops/7/inventory/1','Trusted shop path');
$check(!isset($api->calls[0][1]['id_shop'],$api->calls[0][1]['id_employee']),'Ignore actor and shop input');
foreach(['-1','0.00001','abc'] as $bad){$invalid=$data;$invalid['in_stock']=$bad;try{$service->save(7,1,$invalid);throw new Exception('Invalid accepted');}catch(RuntimeException $e){$check($e->getCode()===422,'Reject invalid quantity');}}
$check($api->calls[0][1]['expected_movement_id']==='9007199254740993','Preserve exact BIGINT movement identifier');
foreach(['', '-1', '01', '1.5', '10000000000000000000', 123, null, true, []] as $bad){$invalid=$data;$invalid['expected_movement_id']=$bad;try{$service->save(7,1,$invalid);throw new Exception('Invalid movement accepted');}catch(RuntimeException $e){$check($e->getCode()===422,'Reject invalid movement identifier');}}
$check(count($api->calls)===1,'Invalid input never reaches API');
$zero=$data;$zero['expected_movement_id']='0';$service->save(7,1,$zero);
$check($api->calls[1][1]['expected_movement_id']==='0','Accept product without movements');
$legacy=$data;unset($legacy['expected_movement_id']);$service->save(7,1,$legacy);
$check(!array_key_exists('expected_movement_id',$api->calls[2][1]),'Preserve legacy payload without inventing a movement identifier');
$loader=new Twig\Loader\ChainLoader([new Twig\Loader\ArrayLoader(['layouts/franchise_ui.twig'=>'<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{font:16px Arial;margin:20px;background:#f7f3ef}*{box-sizing:border-box}.fb-card{background:white;padding:16px;margin:12px 0;border-radius:12px}.table-responsive{overflow-x:auto}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:12px}.btn,button{padding:10px;border-radius:8px;cursor:pointer}.form-control{padding:10px;width:100%;margin-bottom:12px}dialog{box-shadow:0 5px 30px #888}.alert{padding:12px}.alert-danger{background:#ffe2e2}.mb-3{margin-bottom:16px}.d-flex{display:flex;gap:12px;flex-wrap:wrap}.text-muted{color:#666}small{display:block}</style></head><body>{% block page_heading %}{% endblock %}{% block content %}{% endblock %}</body></html>']),new Twig\Loader\FilesystemLoader(dirname(__DIR__,2).'/views')]);
$twig=new Twig\Environment($loader,['autoescape'=>'html','strict_variables'=>true]);
$products=[['id_product'=>1,'name'=>'Chleb pszenny','in_stock'=>'999.0000','inventory_tracking_enabled'=>1,'inventory_initialized_at'=>null,'last_movement_id'=>'0','reserved_quantity'=>0,'is_piece_based'=>1,'is_divisible'=>0],['id_product'=>2,'name'=>'Ciasto <test>','in_stock'=>'10.0000','inventory_tracking_enabled'=>1,'inventory_initialized_at'=>'2026-09-09 00:00:00','last_movement_id'=>'9007199254740993','reserved_quantity'=>2,'is_piece_based'=>1,'is_divisible'=>0]];
foreach(['pl','en','fr','nl','it'] as $lang){
 $t=json_decode(file_get_contents(dirname(__DIR__,2).'/public/resources/lang/page/'.$lang.'/product-stock.json'),true,512,JSON_THROW_ON_ERROR);
 $html=$twig->render('product-stock/index.twig',['translations'=>$t,'products'=>$products,'csrf'=>'test-csrf','root'=>'/panel','user'=>['idShop'=>7],'error'=>false]);
 $check(str_contains($html,$t['stock_title']),'Translated title '.$lang);
 $check(str_contains($html,'Ciasto &lt;test&gt;'),'Escape product name '.$lang);
 if($lang==='pl')file_put_contents('/tmp/panel-stock-fixture.html',$html);
}
echo "Panel stock: $checks checks PASS\n";
