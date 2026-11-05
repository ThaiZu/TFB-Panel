<?php
session_save_path(sys_get_temp_dir());
$root = dirname(__DIR__, 2);
require $root.'/public/vendor/autoload.php';
require_once $root.'/core/GlobalRegistry.php';
use App\User\Services\ClientOrderService;
use App\User\Services\ClientService;
use App\User\Services\ProductService;
use App\User\Repositories\Franchise\FranchiseOrderRepository;
use App\User\Controllers\Client\OrderController;
use App\User\Core\FranchiseCsrf;
use Symfony\Component\HttpFoundation\Request;
class OperationOrders extends ClientOrderService {
    public array $calls=[];
    public array $order=['id'=>9,'id_shop'=>2,'id_order_status'=>1,'id_transaction'=>null,'products'=>[['id'=>18,'id_product'=>7,'id_product_portion'=>3,'product_portion_type'=>'HALF','quantity'=>'1.5','unit_gross_price'=>'2.50','weight_grams'=>200]]];
    public function __construct() {}
    public function getEditorOrder(int $id): array { return $this->order; }
    public function patch($id,$data) { $this->calls[]=[$id,$data];return ['success'=>true,'code'=>200]; }
    public function delete($id) {$this->calls[]=[$id,'delete'];return ['success'=>true,'code'=>200];}
    public function insert($data) {$this->calls[]=$data;return ['success'=>true,'code'=>201];}
}
class OperationClients extends ClientService {public function __construct() {}}
class OperationProducts extends ProductService {public function __construct() {}}
class OperationScope extends FranchiseOrderRepository {
    public string $channel='internal'; public int $status=1; public array $shops=[];
    public function __construct() {}
    public function getOrder(int $shopId,int $id):array {$this->shops[]=$shopId;return ['id'=>$id,'id_shop'=>$shopId,'channel'=>$this->channel,'id_order_status'=>$this->status];}
}
class OperationController extends OrderController {
    public array $input=[];
    protected function getJson(Request $request):array{return $this->input;}
}
$orders=new OperationOrders();$scope=new OperationScope();$c=new OperationController($orders,new OperationProducts(),new OperationClients(),$scope);
GlobalRegistry::set('user',new class {public function getIdShop(){return 2;}});
$checks=0;$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$_GET=['shop_id'=>999];
$r=$c->getEditorById(9);$body=json_decode($r->getContent(),true);
$check($r->getStatusCode()===200 && end($scope->shops)===2,'Shop comes from session');
$check($body['data']['products'][0]['id_product_portion']===3 && $body['data']['products'][0]['weight_grams']===200,'Raw editor preserves portion and weight');
$c->input=['po_hash'=>'PO-42'];
$check($c->update(9)->getStatusCode()===403 && !$orders->calls,'No writes without CSRF');
$_SERVER['HTTP_X_CSRF_TOKEN']=FranchiseCsrf::token();
$check($c->update(9)->getStatusCode()===200 && $orders->calls[0][1]===['po_hash'=>'PO-42'],'PO update uses narrow payload');
$c->input=['id_client'=>3];$check($c->update(9)->getStatusCode()===200,'Client update supported');
$c->input=['products'=>$orders->order['products']];$check($c->update(9)->getStatusCode()===200,'Unpaid lines editable');
$before=count($orders->calls);$orders->order['id_transaction']=33;
$check($c->update(9)->getStatusCode()===409 && count($orders->calls)===$before,'Paid lines cannot change');
$check($c->delete(9)->getStatusCode()===409 && count($orders->calls)===$before,'Paid order cannot be removed');
$orders->order['id_transaction']=null;
foreach ([2,3,4,99] as $status) {
    $scope->status=$status;
    $c->input=['po_hash'=>'LOCKED'];
    $check($c->update(9)->getStatusCode()===409 && count($orders->calls)===$before,'Closed status blocks PO');
    $check($c->delete(9)->getStatusCode()===409 && count($orders->calls)===$before,'Closed status blocks delete');
}
$scope->status=5;$orders->order['id_order_status']=5;
$check($c->getEditorById(9)->getStatusCode()===200,'Preparation status stays editable despite numeric id5');
$scope->status=1;$orders->order['id_order_status']=1;$scope->channel='webshop';
$check($c->update(9)->getStatusCode()===409 && count($orders->calls)===$before,'Webshop legacy edit blocked server side');
$check($c->delete(9)->getStatusCode()===409 && count($orders->calls)===$before,'Webshop legacy deletion blocked');
$scope->channel='internal';$orders->order['id_shop']=8;
$check($c->getEditorById(9)->getStatusCode()===403,'Cross-shop detail rejected');
$orders->order['id_shop']=2;$c->input=['id_shop'=>8];
$check($c->update(9)->getStatusCode()===422 && count($orders->calls)===$before,'Mass assignment blocked');
$check($c->delete(9)->getStatusCode()===200,'Unpaid internal order deletion supported');
$c->input=['id_client'=>3,'pick_up_datetime'=>'2026-10-20 12:00:00','products'=>$orders->order['products'],'id_transaction'=>444];
$check($c->insertOrder()->getStatusCode()===422,'Create rejects transaction/status injection');
unset($c->input['id_transaction']);$c->input['products'][0]['quantity']=-1;
$check($c->insertOrder()->getStatusCode()===422,'Negative quantities rejected server side');
$c->input['products'][0]['quantity']=1.5;$c->input['pick_up_datetime']='2026-02-30 12:00:00';
$check($c->insertOrder()->getStatusCode()===422,'Invalid calendar date rejected server side');
$c->input['pick_up_datetime']='2026-10-20 12:00:00';
$check($c->insertOrder()->getStatusCode()===201,'Valid create forwarded');
GlobalRegistry::set('user',null);$check($c->getEditorById(9)->getStatusCode()===403,'Missing shop blocks read');
if (session_status() === PHP_SESSION_ACTIVE) session_destroy();echo "PASS: $checks order operation checks\n";
