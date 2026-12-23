<?php
namespace App\User\Controllers\Product;
use App\User\Controllers\Controller;
use App\User\Services\Product\StockService;
use App\User\Core\FranchiseCsrf;
use GlobalRegistry;
use Throwable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class StockController extends Controller
{
    public function __construct(private StockService $service) {}
    private function shop(): int
    {
        $user=GlobalRegistry::get('user');
        return is_object($user) && method_exists($user,'getIdShop') ? (int)$user->getIdShop() : 0;
    }
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('products', 'pdb_products', 'stock')) { $this->view('shop-dashboard/index', $screen); return; }
        $data=['products'=>[],'error'=>false,'errorKey'=>'failed','csrf'=>FranchiseCsrf::token()];
        try { $data['products']=$this->service->all($this->shop()); }
        catch(Throwable $e) {
            $data['error']=true;
            $code=in_array($e->getCode(),[401,403,404],true)?$e->getCode():502;
            $data['errorKey']=in_array($code,[401,403,404],true)?'denied':'failed';
            http_response_code($code);
            error_log('PanelStock: list request failed (HTTP '.$code.')');
        }
        header('Cache-Control: private, no-store');
        $this->view('product-stock/index',$data);
    }
    public function movements(): void
    {
        $data = ['history' => [], 'error' => false];
        try {
            $data['history'] = $this->service->movements($this->shop(), Request::createFromGlobals()->query->all());
        } catch (Throwable $e) {
            $data['error'] = true;
            $data['errorKey'] = in_array($e->getCode(), [401, 403], true) ? 'denied' : 'movement_failed';
            error_log('PanelStock: movement history request failed (HTTP ' . ((int) $e->getCode()) . ')');
        }
        header('Cache-Control: private, no-store');
        $this->view('product-stock/movements', $data);
    }

    public function exportMovements(): Response
    {
        try {
            $result = $this->service->exportMovements($this->shop(), Request::createFromGlobals()->query->all());
            $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($result['filename'] ?? 'product-movements.csv'));
            return new Response((string) ($result['data'] ?? ''), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        } catch (Throwable $e) {
            $code = in_array($e->getCode(), [401, 403, 422], true) ? $e->getCode() : 502;
            return new Response('', $code);
        }
    }

    public function read(int $id): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            foreach ($this->service->all($this->shop()) as $product) {
                if ((int) $product['id_product'] === $id) {
                    return $this->json(['success' => true, 'product' => $product, 'csrf' => FranchiseCsrf::token()], 200);
                }
            }
            return $this->json(['success' => false, 'reason' => 'failed'], 404);
        } catch (Throwable $error) {
            $denied = in_array($error->getCode(), [401, 403], true);
            return $this->json(['success' => false, 'reason' => $denied ? 'denied' : 'failed'], $denied ? $error->getCode() : 502);
        }
    }

    public function save(int $id): mixed
    {
        try {
            $data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);
            if (!is_array($data)) throw new \RuntimeException('Invalid input',422);
            if (!FranchiseCsrf::validate($data['_csrf'] ?? null)) throw new \RuntimeException('Forbidden',403);
            $state=$this->service->save($this->shop(),$id,$data);
            // Refresh the canonical row, including reservations and the exact BIGINT
            // movement token needed for another adjustment without a page reload.
            $product=null;
            foreach($this->service->all($this->shop()) as $row) if((int)$row['id_product']===$id){$product=$row;break;}
            if($product===null) throw new \RuntimeException('Inventory confirmation unavailable',502);
            return $this->json(['success'=>true,'data'=>$state,'product'=>$product],200);
        } catch(Throwable $e) {
            $code=in_array($e->getCode(),[401,403,404,409,422],true)?$e->getCode():502;
            return $this->json(['success'=>false,'reason'=>match($code){409=>'conflict',401,403=>'denied',422=>'invalid',default=>'failed'}],$code);
        }
    }
}
