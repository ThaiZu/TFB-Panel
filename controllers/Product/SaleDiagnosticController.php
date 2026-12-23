<?php
namespace App\User\Controllers\Product;
use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use GlobalRegistry;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
final class SaleDiagnosticController extends Controller
{
    public function __construct(private ApiClient $api) {}
    private function fetch(?int $product=null):array
    {
        $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
        if($shop<=0)throw new \RuntimeException('Shop required',403);
        $path='/shops/'.$shop.'/products'.($product===null?'':'/'.$product).'/sale-diagnostics';
        $r=$this->api->get($path);
        if(!($r['success']??false)||!is_array($r['data']??null))throw new \RuntimeException('Diagnostic unavailable',in_array($r['code']??0,[401,403,404],true)?$r['code']:503);
        return $r['data'];
    }
    public function index():void
    {
        if ($screen = ShopDashboardScreen::data('products', 'pdb_products', 'caisse')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Cache-Control: private, no-store');$data=null;
        try{$data=$this->fetch();}catch(\Throwable $e){http_response_code(in_array($e->getCode(),[401,403],true)?$e->getCode():503);error_log('Panel sale diagnostic unavailable');}
        $this->view('product-sale-diagnostics/index',['diagnostics'=>$data]);
    }
    public function detail(int $id)
    {
        header('Cache-Control: private, no-store');
        try{return $this->json(['success'=>true,'data'=>$this->fetch($id)]);}
        catch(\Throwable $e){return $this->json(['success'=>false],in_array($e->getCode(),[401,403,404],true)?$e->getCode():503);}
    }
}
