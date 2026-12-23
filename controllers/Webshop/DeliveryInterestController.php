<?php
namespace App\User\Controllers\Webshop;
use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Core\FranchiseCsrf;
use App\User\Services\Webshop\DeliveryInterestService;
use GlobalRegistry;
final class DeliveryInterestController extends Controller
{
    public function __construct(private DeliveryInterestService $service) {}
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::deliveries('offices')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Cache-Control: private, no-store');
        $this->view('webshop-delivery-interests/index',['csrf'=>FranchiseCsrf::token()]);
    }
    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
            if($_SERVER['REQUEST_METHOD']==='GET')return $this->json(['success'=>true,'data'=>['items'=>$this->service->list($shop)]]);
            $input=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($input)||!FranchiseCsrf::validate($input['_csrf']??null))throw new \RuntimeException('Forbidden',403);
            return $this->json(['success'=>true,'data'=>$this->service->updateStatus($shop,(int)($input['id']??0),(string)($input['management_status']??''))]);
        } catch(\Throwable $e) {
            $code=$e instanceof \JsonException?422:(in_array($e->getCode(),[401,403,404,422,503],true)?$e->getCode():502);
            return $this->json(['success'=>false,'reason'=>$code===403?'denied':($code===422?'invalid':'failed')],$code);
        }
    }
}
