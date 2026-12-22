<?php
declare(strict_types=1);
namespace App\User\Controllers\Production;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Production\WeeklyTemplateRepository;
use App\User\Repositories\Production\ProductionRepository;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use GlobalRegistry;
use RuntimeException;

final class WeeklyTemplateController extends Controller
{
    public function __construct(private WeeklyTemplateRepository $repository, private ProductionRepository $production) {}
    public function index(): void
    {
        if ($screen=ShopDashboardScreen::data('production','pdb_production','modele')) { $this->view('shop-dashboard/index',$screen);return; }
        header('Cache-Control: private, no-store');$model=null;$error=false;$csrf='';
        try {
            $csrf=FranchiseCsrf::token();
            $date=$_GET['date']??null;
            if($date!==null&&!is_string($date))throw new RuntimeException('invalid',422);
            $shop=$this->shop();
            $model=$this->repository->overview($shop,$date);
            $model['production_config']=null;
            try {
                // The plan scope avoids the Parameters catalogue and sales metrics.
                $settings=$this->production->readPlanSettings($shop);
                $model['production_config']=array_intersect_key($settings['config'],array_flip(['cycles','weekdays','categories']));
            } catch (\Throwable) {
                // Keep the editable plan available; the preview shows unavailable.
            }
        } catch(\Throwable $e) {
            http_response_code($this->status($e));$error=true;
        }
        $this->view('production-planning/weekly',['model'=>$model,'failed'=>$error,'csrf'=>$csrf,'page'=>'weekly',
            'assetVersion'=>hash('sha256',hash_file('sha256',__DIR__.'/../../public/assets/js/production-weekly-template.js').hash_file('sha256',__DIR__.'/../../public/assets/css/production-weekly-template.css'))]);
    }
    public function pdf(): void
    {
        header('Cache-Control: private, no-store');
        try {
            $query=[];
            foreach(['days','shelf_lives','mandatory'] as $key){
                $value=$_GET[$key]??($key==='mandatory'?'all':null);
                if(!is_string($value)||strlen($value)>64)throw new RuntimeException('invalid',422);
                $query[$key]=$value;
            }
            $pdf=$this->repository->pdf($this->shop(),$query);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="production-list.pdf"');
            header('Content-Length: '.strlen($pdf));echo $pdf;
        } catch(\Throwable $e) {
            http_response_code($this->status($e));header('Content-Type: application/json');
            echo json_encode(['success'=>false,'status'=>$this->status($e)]);
        }
    }
    public function statistics(): void
    {
        $this->respond(function():array{
            $query=[];foreach(['date','products','mode'] as $key){if(!is_string($_GET[$key]??null))throw new RuntimeException('invalid',422);$query[$key]=$_GET[$key];}
            return $this->repository->statistics($this->shop(),$query);
        });
    }
    public function save(string $product): void
    {
        $this->respond(function()use($product):array{
            if(!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN']??null))throw new RuntimeException('csrf',403);
            $raw=file_get_contents('php://input',false,null,0,65537);if(!is_string($raw)||strlen($raw)>65536)throw new RuntimeException('size',413);
            try{$body=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new RuntimeException('invalid',422);}
            if(!is_array($body)||array_is_list($body))throw new RuntimeException('invalid',422);
            return $this->repository->save($this->shop(),(int)$product,$body);
        });
    }
    private function shop(): int {$user=GlobalRegistry::get('user');$shop=is_object($user)&&method_exists($user,'getIdShop')?(int)$user->getIdShop():0;if($shop<1)throw new RuntimeException('access',403);return $shop;}
    private function status(\Throwable $e): int{return in_array($e->getCode(),[401,403,404,409,413,422,503],true)?$e->getCode():502;}
    private function respond(callable $action): void
    {
        header('Cache-Control: private, no-store');header('Content-Type: application/json');
        try{echo json_encode(['success'=>true,'data'=>$action()],JSON_THROW_ON_ERROR);}
        catch(\Throwable $e){http_response_code($this->status($e));echo json_encode(['success'=>false,'status'=>$this->status($e)]+($e->getMessage()==='mandatory_minimum'?['code'=>'mandatory_minimum']:[]));}
    }
}
