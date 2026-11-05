<?php
// Offline transport and controller checks: no API/database/provider calls.
require dirname(__DIR__,2).'/public/vendor/autoload.php';
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Franchise\DeliveryRouteRepository;
use App\User\Controllers\Franchise\DeliveryRouteController;
use Symfony\Component\HttpFoundation\Request;
function builderCheck(bool $ok,string $why):void {if(!$ok)throw new RuntimeException($why);}
class BuilderApiFixture extends ApiClient {
 public array $calls=[];
 public function __construct(){}
 public function get($endpoint,$decode_json=true){$this->calls[]=$endpoint;return ['success'=>true,'data'=>['date'=>'2026-09-16','routes'=>[],'sites'=>[],'assignments'=>[],'orders'=>[],'clients'=>[],'offices'=>[]]];}
 public function post($endpoint,$data,?int $timeoutMs=null){$this->calls[]=[$endpoint,$data];return ['success'=>true,'data'=>['id'=>42]];}
}
GlobalRegistry::set('user',new class{public function getIdShop(){return 2;}});
$api=new BuilderApiFixture();$repo=new DeliveryRouteRepository($api);$controller=new DeliveryRouteController($repo);
session_save_path(sys_get_temp_dir());
$token=FranchiseCsrf::token();
try {
 foreach(['wizard','preview','delete','site','assignment'] as $operation){
  $body=['id'=>42,'id_shop'=>999];
  Request::setFactory(fn()=>new Request([],[],[],[],[],['HTTP_X_CSRF_TOKEN'=>$token],json_encode($body)));
  $response=$controller->mutate($operation);
  builderCheck($response->getStatusCode()===200,'Success '.$operation);
  builderCheck(str_contains(end($api->calls)[0],'/panel/shops/2/franchise/'),'Authenticated shop scope '.$operation);
  builderCheck(json_decode($response->getContent(),true)['data']['id']===42,'JSON envelope');
 }
 $count=count($api->calls);
 foreach([['{}','bad',403],['{',$token,422],['[]',$token,422],[str_repeat('x',65537),$token,422]] as [$body,$csrf,$status]){
  Request::setFactory(fn()=>new Request([],[],[],[],[],['HTTP_X_CSRF_TOKEN'=>$csrf],$body));
  builderCheck($controller->mutate('wizard')->getStatusCode()===$status,'Invalid/CSRF status');
 }
 builderCheck(count($api->calls)===$count,'Invalid requests must not reach API');
 $_GET['date']='2026-09-16';
 builderCheck($controller->data()->getStatusCode()===200,'Overview JSON');
 $routes=FastRoute\simpleDispatcher(require dirname(__DIR__,2).'/core/Routes/Franchise/DeliveryRoutes.php');
 foreach(['wizard','preview','delete','site','assignment'] as $action)builderCheck($routes->dispatch('POST','/ajax/client-orders/delivery-routes/'.$action)[0]===FastRoute\Dispatcher::FOUND,'Registered mutation');
 builderCheck($routes->dispatch('GET','/ajax/client-orders/delivery-routes/delete')[0]===FastRoute\Dispatcher::METHOD_NOT_ALLOWED,'GET cannot archive');
} finally {Request::setFactory(null);if (session_status() === PHP_SESSION_ACTIVE) session_destroy();}
echo "PASS: delivery builder JSON, session shop scope, CSRF, malformed payload guards and routes\n";
