<?php
declare(strict_types=1);
namespace App\User\Controllers\Production;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Repositories\Production\ProductionValidationException;
use App\User\Services\Production\ProductionService;
use GlobalRegistry;
use RuntimeException;

class ProductionController extends Controller
{
    public function __construct(private ProductionService $production) {}

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        if (!isset($_GET['page'])) {
            $query = $_GET;
            unset($query['page'], $query['url']);
            header('Location: '.ROOT.'/production/weekly-template'.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : ''), true, 302);
            return;
        }
        $page = $_GET['page'];
        $legacyPages = ['suivi'=>'tracking', 'cloture'=>'closing', 'fours'=>'ovens'];
        if (is_string($page) && isset($legacyPages[$page])) {
            $query = $_GET;
            $query['page'] = $legacyPages[$page];
            header('Location: ?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986), true, 302);
            return;
        }
        if (!is_string($page) || !in_array($page,['params','plan','tracking','closing','ovens'],true)) { http_response_code(404); return; }
        $data = ['loaded'=>false, 'settings'=>null, 'resources'=>null, 'errorKey'=>null, 'csrf'=>'', 'draftScope'=>'','page'=>$page,'workspace'=>null];
        try {
            $data['csrf'] = FranchiseCsrf::token();
            $shop = $this->shop();
            if ($page === 'params') $data = array_merge($data, $this->production->get($shop), ['loaded'=>true]);
            else { $data['workspace']=$this->production->workspace($shop,$page,$_GET['date'] ?? null); $data['loaded']=true; }
            $user = GlobalRegistry::get('user');
            $data['draftScope'] = hash('sha256', $data['csrf'].'|'.get_class($user).'|'.(method_exists($user, 'getId') ? (string)$user->getId() : ''));
        } catch (\Throwable $error) {
            $status = self::status($error);
            http_response_code($status);
            $data['errorKey'] = self::errorKey($status);
        }
        if (($_GET['format'] ?? '') === 'json') {
            $this->sendJson($data['loaded'] ? ['success'=>true, 'data'=>$page === 'params' ? ['settings'=>$data['settings'], 'resources'=>$data['resources']] : $data['workspace']]
                : ['success'=>false, 'reason'=>$data['errorKey']]);
            return;
        }
        $scripts=[$page === 'params' ? 'shop-production.js' : 'shop-production-workspace.js'];
        if ($page === 'ovens') $scripts[]='shop-production.js';
        $hashes=array_map(fn(string $script): string=>hash_file('sha256', __DIR__.'/../../public/assets/js/'.$script),$scripts);
        $data['assetVersion'] = hash('sha256', implode('', $hashes).hash_file('sha256', __DIR__.'/../../public/assets/css/shop-production.css'));
        $this->view($page === 'params' ? 'shop-production/params' : 'shop-production/workspace', $data);
    }

    public function saveSettings(): void { $this->save('settings'); }
    public function saveResources(): void { $this->save('resources'); }
    public function savePlan(): void { $this->write('plan'); }
    public function recalculate(string $id): void { $this->write('recalculate',$id); }
    public function regenerate(string $id): void { $this->write('regenerate',$id); }
    public function receipt(): void { $this->write('receipt'); }
    public function cycleReceipt(): void { $this->write('cycle-receipt'); }
    public function correctReceipt(string $id): void { $this->write('receipt-correction',$id); }
    public function retrySales(): void { $this->write('sale-retry'); }
    public function physicalReturn(): void { $this->write('physical-return'); }
    public function assignReceipt(string $id): void { $this->write('assignment',$id); }
    public function waste(): void { $this->write('waste'); }
    public function closeDay(): void { $this->write('closing'); }
    public function correctClosing(string $id): void { $this->write('closing-correction',$id); }
    public function simulate(): void { $this->write('simulate'); }
    public function saveSchedule(): void { $this->write('schedule'); }

    public function weeklyPlanPdf(): void
    {
        try {
            $document=$this->production->weeklyPlanPdf($this->shop(),$_GET['date'] ?? null);
            header('Cache-Control: private, no-store');header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9._-]/','-',$document['filename']).'"');
            header('Content-Length: '.strlen($document['pdf']));echo $document['pdf'];
        } catch (\Throwable $error) { $this->fail($error); }
    }

    public function events(): void
    {
        try { $this->sendJson(['success'=>true,'data'=>$this->production->events($this->shop(),$_GET['date'] ?? null,$_GET['cursor'] ?? null)]); }
        catch (\Throwable $error) { $this->fail($error); }
    }

    public function returnSales(): void
    {
        try { $this->sendJson(['success'=>true,'data'=>$this->production->returnSales($this->shop(),$_GET['date'] ?? null,$_GET['cursor'] ?? null)]); }
        catch (\Throwable $error) { $this->fail($error); }
    }

    private function write(string $operation, ?string $id = null): void
    {
        try {
            $shop=$this->shop();
            if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) throw new RuntimeException('csrf',403);
            $limit=in_array($operation,['closing','closing-correction'],true) ? 8388608 : 2097152;
            $raw=file_get_contents('php://input',false,null,0,$limit+1);
            if (!is_string($raw) || strlen($raw)>$limit) throw new RuntimeException('size',413);
            try { $body=json_decode($raw,true,64,JSON_THROW_ON_ERROR); } catch (\JsonException) { throw new RuntimeException('invalid',422); }
            $this->sendJson(['success'=>true,'data'=>$this->production->command($shop,$operation,$body,$id,$_GET['date'] ?? null)]);
        } catch (\Throwable $error) { $this->fail($error); }
    }

    private function fail(\Throwable $error): void
    {
        $status=self::status($error); http_response_code($status);
        $body=['success'=>false,'reason'=>self::errorKey($status)];
        if ($status===422 && $error instanceof ProductionValidationException && $error->validationErrors!==[]) $body['validation']=$error->validationErrors;
        if (preg_match('/^[A-Z][A-Z0-9_]{0,95}$/D',$error->getMessage())) $body['code']=$error->getMessage();
        $this->sendJson($body);
    }

    private function save(string $section): void
    {
        try {
            $shop = $this->shop();
            if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) throw new RuntimeException('csrf', 403);
            $raw = file_get_contents('php://input', false, null, 0, 2097153);
            if (!is_string($raw) || strlen($raw) > 2097152) throw new RuntimeException('size', 413);
            try { $command = json_decode($raw, true, 64, JSON_THROW_ON_ERROR); }
            catch (\JsonException) { throw new RuntimeException('invalid', 422); }
            $this->sendJson(['success'=>true, 'data'=>$this->production->save($shop, $section, $command)]);
        } catch (\Throwable $error) {
            $status = self::status($error);
            http_response_code($status);
            $response=['success'=>false, 'reason'=>self::errorKey($status)];
            if ($status===422 && $error instanceof ProductionValidationException && $error->validationErrors!==[]) $response['validation']=$error->validationErrors;
            $this->sendJson($response);
        }
    }

    private function shop(): int
    {
        $user = GlobalRegistry::get('user');
        $shop = is_object($user) && method_exists($user, 'getIdShop') ? (int)$user->getIdShop() : 0;
        if ($shop < 1) throw new RuntimeException('access', 403);
        return $shop;
    }

    private static function status(\Throwable $error): int
    {
        return in_array($error->getCode(), [401,403,404,409,413,422,500,502,503], true) ? $error->getCode() : 502;
    }
    private static function errorKey(int $status): string
    {
        return match ($status) { 401=>'session', 403=>'access', 409=>'conflict', 413,422=>'invalid', default=>'unavailable' };
    }
    private function sendJson(array $data): void
    {
        header('Content-Type: application/json'); header('Cache-Control: private, no-store');
        echo json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
