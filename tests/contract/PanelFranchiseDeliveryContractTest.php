<?php
// Offline: no HTTP, database, provider, secrets or container bootstrap.
require_once dirname(__DIR__,2).'/public/vendor/autoload.php';
require_once dirname(__DIR__,2).'/core/ApiClient.php';
require_once dirname(__DIR__,2).'/repositories/Franchise/DeliveryRouteRepository.php';
use App\User\Core\ApiClient;
use App\User\Repositories\Franchise\DeliveryRouteRepository;
function deliveryCheck(bool $v,string $message): void {if(!$v)throw new RuntimeException($message);}
class DeliveryFakeApi extends ApiClient
{
    public array $calls=[]; public array $response=[];
    public function __construct(){}
    public function get($endpoint,$decode_json=true){$this->calls[]=$endpoint;return $this->response;}
    public function post($endpoint,$data, ?int $timeoutMs = null){$this->calls[]=[$endpoint,$data];return $this->response;}
}
$api=new DeliveryFakeApi();$repo=new DeliveryRouteRepository($api);
$data=['date'=>'2026-09-07','routes'=>[],'sites'=>[],'assignments'=>[],'orders'=>[],'clients'=>[]];
$api->response=['success'=>true,'data'=>$data];
deliveryCheck($repo->overview(7,'2026-09-07')===$data,'Preserve plan');
deliveryCheck($api->calls[0]==='/panel/shops/7/franchise/delivery-routes?date=2026-09-07','Scoped endpoint');
foreach([['success'=>false,'code'=>403],['success'=>true,'data'=>'<html>login</html>'],['success'=>true,'data'=>array_replace($data,['sites'=>[['id'=>1,'id_shop'=>8]]])]] as $r){
    $api->response=$r;$thrown=false;try{$repo->overview(7,'2026-09-07');}catch(RuntimeException $e){$thrown=true;}deliveryCheck($thrown,'Reject error/cross-shop response');
}
$calls=count($api->calls);try{$repo->overview(7,'2026-02-30');}catch(RuntimeException $e){}deliveryCheck(count($api->calls)===$calls,'Invalid date no HTTP');
$api->response=['success'=>true,'data'=>['id'=>8]];
$repo->save(7,'route',['name'=>'A']);deliveryCheck(end($api->calls)[0]==='/panel/shops/7/franchise/delivery-routes/save','Route write through API');
$root=dirname(__DIR__,2);
$twig=new Twig\Environment(new Twig\Loader\FilesystemLoader($root.'/views'),['autoescape'=>'html']);
$twig->parse($twig->tokenize(new Twig\Source(file_get_contents($root.'/views/franchise_delivery/index.twig'),'franchise_delivery/index.twig')));
$source=file_get_contents($root.'/views/franchise_delivery/index.twig');
preg_match_all('/translations\.(delivery_[a-z_]+)/',$source,$matches);
foreach(['pl','en','fr','it','nl'] as $lang){
    $translations=json_decode(file_get_contents($root.'/public/resources/lang/page/'.$lang.'/franchise_delivery.json'),true,512,JSON_THROW_ON_ERROR);
    foreach(array_unique($matches[1]) as $key)deliveryCheck(isset($translations[$key]),'Translation '.$lang.' '.$key);
}
$controller=file_get_contents($root.'/controllers/Franchise/DeliveryRouteController.php');
deliveryCheck(str_contains($controller,'FranchiseCsrf::validate'),'CSRF before writes');
deliveryCheck(!str_contains($controller,'PDO'),'No panel DB');
echo "PASS: delivery transport, tenant/error/date guards, Twig syntax, five languages, CSRF contract\n";
