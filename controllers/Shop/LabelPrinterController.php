<?php
namespace App\User\Controllers\Shop;
use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Shop\LabelPrinterRepository;
use GlobalRegistry;
final class LabelPrinterController extends Controller
{
 public function __construct(private LabelPrinterRepository $repository) {}
 public function index():void {if($screen=ShopDashboardScreen::data('settings','pdb_settings','etiquettes')){$this->view('shop-dashboard/index',$screen);return;}header('Cache-Control: private, no-store');$this->view('shop/label-printer',['csrf'=>FranchiseCsrf::token()]);}
 public function data():mixed
 {
  header('Cache-Control: private, no-store');
  try{$user=GlobalRegistry::get('user');$shop=is_object($user)?(int)$user->getIdShop():0;$data=null;
   if($_SERVER['REQUEST_METHOD']!=='GET'){$body=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($body)||!FranchiseCsrf::validate($body['_csrf']??null))throw new \RuntimeException('Forbidden',403);
    if(!array_key_exists('device_id',$body)||($body['device_id']!==null&&(!is_int($body['device_id'])||$body['device_id']<1))||!is_bool($body['auto_receipts']??null))throw new \RuntimeException('Invalid input',422);$data=['device_id'=>$body['device_id'],'auto_receipts'=>$body['auto_receipts']];}
   return $this->json(['success'=>true,'data'=>$this->repository->request($shop,$data)],200);
  }catch(\Throwable $e){error_log('[Label printer] Configuration failed: '.$e->getCode());return $this->json(['success'=>false],in_array($e->getCode(),[401,403,409,422],true)?$e->getCode():502);}
 }
}
