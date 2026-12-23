<?php
namespace App\User\Controllers\Franchise;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Franchise\CampaignRepository;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use GlobalRegistry;

class CampaignController extends Controller
{
    public function __construct(private CampaignRepository $campaigns) {}
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('marketing', 'pdb_marketing', 'campagnes')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->render();
    }
    public function create(): void { $this->render(null, [], 'form'); }
    public function show(int $id): void { $this->render(null, [], 'detail', $id); }
    public function edit(int $id): void { $this->render(null, [], 'form', $id); }
    public function save(): void
    {
        $submitted=[];
        foreach (['id','version','name','description','client_target','status','starts_on','ends_on'] as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) { $submitted[$field]=$_POST[$field]; }
        }
        if (!FranchiseCsrf::validate($_POST['_csrf']??null)) {
            http_response_code(403); $this->render('access',$submitted); return;
        }
        try {
            if (isset($_POST['brief_json'])) {
                if (!is_string($_POST['brief_json']) || strlen($_POST['brief_json'])>240000) throw new \RuntimeException('Invalid',413);
                $brief=json_decode($_POST['brief_json'],true);
                if (!is_array($brief) || ($brief!==[] && array_is_list($brief))) throw new \RuntimeException('Invalid',422);
                $submitted['brief']=$brief;
            }
            foreach (['id','version','name','description','client_target','status','starts_on','ends_on'] as $field) {
                if (isset($_POST[$field]) && !is_string($_POST[$field])) { throw new \RuntimeException('Invalid',422); }
            }
            $result = $this->campaigns->save($this->shop(),$submitted);
            if ($this->wantsJson()) { http_response_code(200); $this->campaignJson(['success'=>true,'data'=>$result]); return; }
            header('Location: '.ROOT.'/franchise/campaigns/'.(int)$result['id'],true,303);
        } catch (\Throwable $e) {
            $status=in_array($e->getCode(),[401,403,404,409,413,422],true)?$e->getCode():502;
            http_response_code($status);
            $this->render(match ($status) { 409=>'conflict',413,422=>'invalid',401,403=>'access',default=>'error' },$submitted);
        }
    }
    public function image(int $id): void
    {
        try {
            if (!FranchiseCsrf::validate($_POST['_csrf']??null)) throw new \RuntimeException('Access',403);
            $image=$_POST['image']??null;
            if (!is_string($image) || strlen($image)>7100000) throw new \RuntimeException('Invalid image',413);
            $data=$this->campaigns->image($this->shop(),$id,$image);
            http_response_code(200);$this->campaignJson(['success'=>true,'data'=>$data]);
        } catch (\Throwable $e) {
            $code=in_array($e->getCode(),[401,403,404,413,422],true)?$e->getCode():502;
            http_response_code($code);$this->campaignJson(['success'=>false,'error'=>$code===403?'access':'builder_image_error']);
        }
    }

    public function analysis(): void
    {
        try {
            if (!FranchiseCsrf::validate($_POST['_csrf']??null)) throw new \RuntimeException('Access',403);
            $raw=$_POST['brief_json']??null;
            if (!is_string($raw) || strlen($raw)>240000) throw new \RuntimeException('Invalid',413);
            $brief=json_decode($raw,true);
            if (!is_array($brief)) throw new \RuntimeException('Invalid',422);
            $data=$this->campaigns->analysis($this->shop(),$brief);
            http_response_code(200); $this->campaignJson(['success'=>true,'data'=>$data]);
        } catch (\Throwable $e) {
            $code=in_array($e->getCode(),[401,403,413,422],true)?$e->getCode():502;
            http_response_code($code);
            $this->campaignJson(['success'=>false,'error'=>$code===422?'invalid':($code===403?'access':'error')]);
        }
    }

    private function wantsJson(): bool { return str_contains($_SERVER['HTTP_ACCEPT']??'','application/json'); }
    private function campaignJson(array $data): void
    {
        header('Content-Type: application/json'); header('Cache-Control: private, no-store');
        echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }

    private function render(?string $error=null,array $submitted=[],string $screen='index',int $id=0): void
    {
        if ($error !== null && $this->wantsJson()) { $this->campaignJson(['success'=>false,'error'=>$error]); return; }
        if ($submitted !== []) {
            $screen = 'form';
            $id = filter_var($submitted['id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]) ?: 0;
        }
        $data=['campaigns'=>[],'error'=>$error,'submitted'=>$submitted,'csrf'=>FranchiseCsrf::token(),'shop'=>$this->shop(),'loaded'=>false];
        try {
            $result=$this->campaigns->read($this->shop());
            $data['campaigns']=$result['campaigns']??[];
            $data['loaded']=true;
        } catch (\Throwable $e) {
            if ($error===null) {
                $status=in_array($e->getCode(),[401,403],true)?$e->getCode():502;
                http_response_code($status); $data['error']=$status===502?'error':'access';
            }
        }
        $data['campaignBase'] = ROOT . '/franchise/campaigns';
        $data['isAdmin'] = false;
                $data['item'] = null;
        $data['canEdit'] = false;
        $data['filters'] = [];
        foreach (['q', 'status', 'target', 'scope'] as $filter) {
            $value = $_GET[$filter] ?? '';
            if (!is_string($value) || strlen($value) > 200) {
                http_response_code(422); $data['error'] = 'invalid'; $value = '';
            }
            $data['filters'][$filter] = $value;
        }
        if ($screen !== 'index') {
            $blank = ['id'=>0,'version'=>0,'name'=>'','description'=>'','client_target'=>'b2b',
                'status'=>'draft','starts_on'=>'','ends_on'=>''];
            if ($id === 0 && $screen === 'form') {
                $data['item'] = $blank;
                $data['canEdit'] = true;
            } else {
                foreach ($data['campaigns'] as $campaign) {
                    if ((int)$campaign['id'] === $id) { $data['item'] = $campaign; break; }
                }
                if ($data['item'] !== null) {
                    $data['canEdit'] = $data['item']['id_shop'] !== null && (int)$data['item']['id_shop'] === $data['shop'];
                    if ($screen === 'form' && !$data['canEdit']) {
                        http_response_code(403); $data['error'] = 'access'; $screen = 'detail';
                    }
                } elseif ($data['loaded'] && $error === null) {
                    http_response_code(404); $data['error'] = 'not_found';
                }
            }
            if ($submitted !== [] && ($data['canEdit'] || !$data['loaded'])) {
                // Keep the submitted version on conflict; never replace it with a newer one.
                $data['item'] = array_merge($blank, $data['item'] ?? [], $submitted);
                $data['canEdit'] = true;
            }
        }
        $data['definition'] = []; $data['references'] = []; $data['monitor'] = null; $data['leads'] = [];
        if ($screen !== 'index' && $data['item'] !== null && $data['loaded']) {
            try {
                $builder=$this->campaigns->builder($this->shop());
                $data['definition']=$builder['definition']; $data['references']=$builder['references']??[];
                // Campaign planning remains available, but the retired CRM cannot create cards.
                if (isset($data['definition']['fields']['create_crm_leads'])) {
                    $data['definition']['fields']['create_crm_leads']['hidden']=true;
                }
                if ((int)$data['item']['id'] > 0) {
                    $detail=$this->campaigns->detail($this->shop(),(int)$data['item']['id']);
                    $data['item']=array_merge($detail['campaign'],$data['canEdit']?$submitted:[]); $data['monitor']=$detail['monitor']??null;
                    $data['leads']=$detail['leads']??[];
                }
            } catch (\Throwable $e) {
                http_response_code(502); $data['error']=$data['error']??'error'; $data['canEdit']=false;
            }
        }
        header('Cache-Control: private, no-store');
        $this->view('franchise_campaign/' . $screen, $data);
    }
    private function shop(): int
    {
        $user=GlobalRegistry::get('user');
        return is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;
    }
}
