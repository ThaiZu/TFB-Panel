<?php
namespace App\User\Controllers\Webshop;
use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Services\Webshop\SettingsService;
use App\User\Repositories\Webshop\SettingsApiException;
use App\User\Core\FranchiseCsrf;
use GlobalRegistry;
final class SettingsController extends Controller
{
    public function __construct(private SettingsService $service) {}
    public function index():void
    {
        if ($screen = ShopDashboardScreen::data('webshop', 'pdb_webshop', ($_GET['tab'] ?? null) === 'produits' ? 'produits' : 'reglages')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Cache-Control: private, no-store');
        $this->view('webshop-settings/index',['csrf'=>FranchiseCsrf::token(),'timezones'=>\DateTimeZone::listIdentifiers(),'asset_version'=>substr(hash('sha256',implode('',array_map(static fn(string $file):string=>hash_file('sha256',__DIR__.'/../../public/assets/js/'.$file),['webshop-settings.js','webshop-special-days.js','webshop-products.js']))),0,12)]);
    }
    public function data():mixed
    {
        header('Cache-Control: private, no-store');
        try{
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;$data=null;
            if($_SERVER['REQUEST_METHOD']!=='GET'){$data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid',422);if(!FranchiseCsrf::validate($data['_csrf']??null))throw new \RuntimeException('Forbidden',403);}
            return $this->json(['success'=>true,'data'=>$this->service->request($shop,$data)],200);
        }catch(\Throwable $e){$code=in_array($e->getCode(),[401,403,409,422,503],true)?$e->getCode():502;
            if(!in_array($code,[403,422],true))error_log('[Webshop settings] Settings request failed: '.$e->getCode().' '.$e->getMessage());
            // The page can report this code to the support. Only a code word of TF Buddy goes with it: the rest of its text stays in the log.
            $word=preg_match('/\A[A-Z][A-Z0-9_]{2,59}\z/',$e->getMessage())===1?$e->getMessage():'';
            $answer=$e instanceof SettingsApiException?['code'=>$e->getCode()>0?trim('HTTP '.$e->getCode().' '.$word):'NO_ANSWER']:[];
            // A conflict (a removed slot still used by a pickup restriction) is for the user to solve: the page says which slot and products.
            if($code===409&&$e instanceof SettingsApiException)return $this->json(['success'=>false,'reason'=>$word?:'failed','errors'=>$word==='WEBSHOP_PICKUP_SLOT_IN_USE'?['slot_label'=>is_string($e->errors['slot_label']??null)?$e->errors['slot_label']:'','products'=>array_values(array_filter((array)($e->errors['products']??[]),'is_string'))]:[]]+$answer,409);
            return $this->json(['success'=>false,'field'=>$code===422&&preg_match('/\A[a-z][a-z0-9_]{1,59}\z/',$e->getMessage())===1?$e->getMessage():null,'reason'=>$code===422?'invalid':($code===403?'denied':'failed')]+$answer,$code);}
    }
    public function mail(): mixed
    {
        header('Cache-Control: private, no-store');
        try{
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
            $method=$_SERVER['REQUEST_METHOD'];$data=null;
            if($method!=='GET'){$data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid',422);if(!FranchiseCsrf::validate($data['_csrf']??null))throw new \RuntimeException('Forbidden',403);}
            return $this->json(['success'=>true,'data'=>$this->service->mail($shop,$data,$method==='POST')],200);
        }catch(\Throwable $e){error_log('[Webshop settings] Mail configuration request failed: '.$e->getMessage());$code=in_array($e->getCode(),[401,403,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$code===422?'invalid':($code===403?'denied':'failed')],$code);}
    }
    public function pickupCutoffs(?string $id = null): mixed
    {
        header('Cache-Control: private, no-store');
        try{
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
            $method=$_SERVER['REQUEST_METHOD'];$data=null;
            if($method!=='GET'){$data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid',422);if(!FranchiseCsrf::validate($data['_csrf']??null))throw new \RuntimeException('Forbidden',403);}
            return $this->json(['success'=>true,'data'=>$this->service->pickupCutoffs($shop,$data,$id===null?null:(int)$id,$method)],$method==='POST'?201:200);
        }catch(SettingsApiException $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$e->getMessage(),'errors'=>$e->errors],$code);}
        catch(\Throwable $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$code===422?'invalid':($code===403?'denied':'failed')],$code);}
    }
    public function products(?string $id = null): mixed
    {
        header('Cache-Control: private, no-store');
        try{
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
            if($id===null)return $this->json(['success'=>true,'data'=>$this->service->products($shop)],200);
            $data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid',422);if(!FranchiseCsrf::validate($data['_csrf']??null))throw new \RuntimeException('Forbidden',403);
            return $this->json(['success'=>true,'data'=>$this->service->product($shop,(int)$id,$data)],200);
        }catch(SettingsApiException $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$e->getMessage(),'errors'=>$e->errors],$code);}
        catch(\Throwable $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$code===422?'invalid':($code===403?'denied':'failed')],$code);}
    }
    public function weekdayDiscounts(): mixed
    {
        header('Cache-Control: private, no-store');
        try{
            $user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
            $method=$_SERVER['REQUEST_METHOD'];$data=null;
            if($method!=='GET'){$data=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new \RuntimeException('Invalid',422);if(!FranchiseCsrf::validate($data['_csrf']??null))throw new \RuntimeException('Forbidden',403);}
            return $this->json(['success'=>true,'data'=>$this->service->weekdayDiscounts($shop,$data)],200);
        }catch(SettingsApiException $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$e->getMessage(),'errors'=>$e->errors],$code);}
        catch(\Throwable $e){$code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;return $this->json(['success'=>false,'reason'=>$code===422?'invalid':($code===403?'denied':'failed')],$code);}
    }
}
