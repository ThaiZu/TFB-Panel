<?php
namespace App\User\Controllers\Franchise;
use App\User\Controllers\Controller;
use App\User\Repositories\Franchise\DeliveryRouteRepository;
use App\User\Core\FranchiseCsrf;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use GlobalRegistry;
class DeliveryRouteController extends Controller
{
    public function __construct(private DeliveryRouteRepository $repository) {}
    public function index(): void
    {
        if($screen=ShopDashboardScreen::deliveries($_GET['tab']??null)) { $this->view('shop-dashboard/index',$screen); return; }
        $this->render();
    }
    public function printPlan(): void
    {
        header('Cache-Control: private, no-store');
        $d=['date'=>$this->date(),'routes'=>[],'sites'=>[],'assignments'=>[],'errorKey'=>null];
        try{$d=array_merge($d,$this->repository->overview($this->shop(),$d['date']));}
        catch(\Throwable $e){$d['errorKey']='delivery_error';http_response_code(502);}
        $this->view('franchise_delivery/print',$d);
    }
    public function save(): void
    {
        if(!FranchiseCsrf::validate($_POST['_csrf']??null)) { http_response_code(403); $this->render('delivery_forbidden'); return; }
        try {
            $d=$_POST;
            if(($d['operation']??'')==='route') $d['site_ids']=array_values(array_filter($d['site_ids']??[],fn($v)=>$v!==''));
            $result=$this->repository->save($this->shop(),(string)($d['operation']??''),$d);
            if(($d['operation']??'')==='calculate') { $this->render(null,$result); return; }
            header('Location: '.ROOT.'/client-orders/delivery-routes?'.http_build_query(['date'=>$this->date(),'saved'=>1]),true,303);
        } catch(\Throwable $e) {
            $code=in_array($e->getCode(),[401,403,404,409,422,503],true)?$e->getCode():502;
            http_response_code($code);
            $key=match($code){401,403=>'delivery_forbidden',409=>'delivery_conflict',422=>'delivery_invalid',default=>'delivery_error'};
            if(($_POST['operation']??'')==='calculate' && in_array($code,[422,502,503],true)) $key='delivery_provider_error';
            if($e->getMessage()==='DELIVERY_SITE_HAS_ORDERS') $key='delivery_site_has_orders';
        if($e->getMessage()==='DELIVERY_ROUTE_NOT_FOUND') $key='delivery_route_not_found';
            $this->render($key,null,$_POST);
        }
    }
    public function data(): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            return $this->json(['ok'=>true,'data'=>$this->repository->overview($this->shop(),$this->date())]);
        } catch (\Throwable $e) { return $this->ajaxError($e); }
    }
    public function googleSettings(): mixed
    {
        header('Cache-Control: private, no-store');
        try { return $this->json(['ok'=>true,'data'=>$this->repository->googleSettings($this->shop())]); }
        catch (\Throwable $e) { return $this->ajaxError($e); }
    }
    public function hub(): mixed
    {
        header('Cache-Control: private, no-store');
        try { return $this->json(['ok'=>true,'data'=>$this->repository->hub($this->shop())]); }
        catch (\Throwable $e) { return $this->ajaxError($e); }
    }
    public function postcodes(): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $query=$_GET['query']??'';
            if(!is_string($query)) throw new \RuntimeException('Invalid query',422);
            return $this->json(['ok'=>true,'data'=>$this->repository->postcodes($this->shop(),$query)]);
        } catch (\Throwable $e) { return $this->ajaxError($e); }
    }
    public function mutate(string $operation): mixed
    {
        header('Cache-Control: private, no-store');
        try {
            $request=\Symfony\Component\HttpFoundation\Request::createFromGlobals();
            if (!FranchiseCsrf::validate($request->headers->get('X-CSRF-Token'))) throw new \RuntimeException('Forbidden',403);
            $raw=$request->getContent();
            if(strlen($raw)>65536) throw new \RuntimeException('Too large',422);
            $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
            if(!is_array($data)||array_is_list($data)) throw new \RuntimeException('Invalid body',422);
            if(!in_array($operation,['wizard','preview','delete','site','site-delete','assignment','google-settings','schedule-save','schedule-delete','closure-save','closure-delete','office-site','membership','member-save','member-status','office-delivery'],true)) throw new \RuntimeException('Invalid operation',404);
            return $this->json(['ok'=>true,'data'=>$this->repository->save($this->shop(),$operation,$data)]);
        } catch (\Throwable $e) { return $this->ajaxError($e,$operation); }
    }
    private function ajaxError(\Throwable $e,string $operation=''): mixed
    {
        $code=$e instanceof \JsonException?422:(int)$e->getCode();
        if(!in_array($code,[401,403,404,409,422,503],true)) $code=502;
        $key=match($code){401,403=>'delivery_forbidden',409=>'delivery_conflict',422=>'delivery_invalid',default=>'delivery_error'};
        if($operation==='preview' && in_array($code,[502,503],true)) $key='delivery_provider_error';
        if($e->getMessage()==='DELIVERY_SITE_HAS_ORDERS') $key='delivery_site_has_orders';
        if($e->getMessage()==='DELIVERY_ROUTE_NOT_FOUND') $key='delivery_route_not_found';
        $key=match($e->getMessage()) {
            'DELIVERY_HUB_MIGRATION_REQUIRED'=>'delivery_hub_migration_required',
            'DELIVERY_CLOSURE_HAS_ORDERS'=>'delivery_closure_has_orders',
            'DELIVERY_ROUTE_CLOSED'=>'delivery_route_closed',
            default=>$key,
        };
        return $this->json(['ok'=>false,'error'=>$key],$code);
    }
    private function date(): string { $v=$_POST['date']??$_GET['date']??date('Y-m-d'); return is_string($v)?$v:''; }
    private function shop(): int { $u=GlobalRegistry::get('user'); return is_object($u)?(int)$u->getIdShop():0; }
    private function render(?string $error=null,?array $calculation=null,?array $draft=null): void
    {
        header('Cache-Control: private, no-store');
        $d=['date'=>$this->date(),'routes'=>[],'sites'=>[],'assignments'=>[],'orders'=>[],'clients'=>[],'offices'=>[],'depot_address'=>'',
            'errorKey'=>$error,'conflict'=>$error==='delivery_conflict','saved'=>isset($_GET['saved']),'csrf_token'=>FranchiseCsrf::token(),'calculation'=>$calculation,'editRoute'=>null,'editSite'=>null];
        try {
            $d=array_merge($d,$this->repository->overview($this->shop(),$d['date']));
            foreach($d['routes'] as $r) if((string)$r['id']===(string)($_GET['route']??$_POST['edit_route']??'')) $d['editRoute']=$r;
            foreach($d['sites'] as $s) if((string)$s['id']===(string)($_GET['site']??'')) $d['editSite']=$s;
        } catch(\Throwable $e) { if(!$error) { $d['errorKey']='delivery_error'; http_response_code(502); } }
        if($draft && in_array($draft['operation']??'', ['route','site'],true)) {
            $safe=[];
            foreach(['id','version','name','start_time','vehicle','depot_address','active','return_to_depot','max_orders','base_cost','cost_per_km','postcodes','address','id_client','access_minutes'] as $key) {
                if(isset($draft[$key])&&is_scalar($draft[$key])) $safe[$key]=(string)$draft[$key];
            }
            if($draft['operation']==='route') {
                $safe['weekdays']=implode(',',array_filter(is_array($draft['weekdays']??null)?$draft['weekdays']:[],fn($v)=>is_scalar($v)&&preg_match('/^[1-7]$/D',(string)$v)));
                $safe['site_ids']=array_values(array_filter(is_array($draft['site_ids']??null)?$draft['site_ids']:[],fn($v)=>is_scalar($v)&&ctype_digit((string)$v)));
                $d['editRoute']=$safe;
            } else $d['editSite']=$safe;
            $d['draft']=true;
        }
        $d['shop_id']=$this->shop();
        $d['officeTranslations']=array_merge(loadTranslations('page',GlobalRegistry::get('lang_code'),'page_components'),loadTranslations('page',GlobalRegistry::get('lang_code'),'offices'));
        foreach(['js'=>'js/delivery-route-builder.js','hub'=>'js/delivery-hub.js','css'=>'css/franchise-ui/delivery-routes.css','office_js'=>'js/offices.js','office_edit'=>'js/offices-edit.js','office_sites'=>'js/offices-sites.js','office_onboarding'=>'js/offices-onboarding.js','office_css'=>'css/offices.css','office_overview'=>'css/offices-overview.css'] as $key=>$asset) {
            $file=__DIR__.'/../../public/assets/'.$asset;
            $d['builderVersions'][$key]=is_file($file)?substr(hash_file('sha256',$file),0,12):'1';
        }
        $this->view('franchise_delivery/index',$d);
    }
}
