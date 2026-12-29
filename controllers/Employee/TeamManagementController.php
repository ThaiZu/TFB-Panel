<?php
declare(strict_types=1);
namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use App\User\Services\Employee\TeamManagementService;
use App\User\Services\EmployeeService;
use App\User\Services\ShopService;
use GlobalRegistry;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

class TeamManagementController extends Controller
{
    public function __construct(private TeamManagementService $team, private EmployeeService $employees, private ShopService $shops) {}

    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $tab=$_GET['tab'] ?? 'responsibility';
        if (!is_string($tab) || !in_array($tab,['employees','responsibility','schedule','attendance'],true)) { http_response_code(404); return; }
        if ($screen = ShopDashboardScreen::data('team', 'pdb_team', $tab)) { $this->view('shop-dashboard/index', $screen); return; }
        // The clockings have no previous page: the planning takes over.
        if ($tab === 'attendance') { header('Location: '.ROOT.'/team/manage?tab=schedule', true, 302); return; }
        $language=(string)GlobalRegistry::get('lang_code');
        $data=['team_tab'=>$tab,'team_copy'=>loadTranslations('page',$language,'team'),
            'team_loaded'=>false,'team_map'=>null,'team_csrf'=>'','employees'=>[], 'workstations'=>[],
            'schedule_copy'=>$tab==='schedule' ? loadTranslations('page',$language,'schedule') : [],
            'selected_employee'=>is_scalar($_GET['employee'] ?? null) ? (int)$_GET['employee'] : 0];
        try {
            $shop=$this->shop();
            if ($tab==='responsibility') {
                $data['team_csrf']=FranchiseCsrf::token();
                $data['team_map']=$this->team->snapshot($shop);
            } elseif ($tab==='employees') {
                $data['employees']=$this->employees->getAll(['positions']);
                $data['workstations']=$this->employees->getWorkstations();
                $data['shop']=$this->shops->getCurrent();
            }
            $data['team_loaded']=true;
        } catch (\Throwable $error) {
            http_response_code(self::status($error));
            error_log('Team management: '.$error->getMessage());
        }
        $data['team_asset_version']=substr(hash('sha256',hash_file('sha256',__DIR__.'/../../public/assets/js/team-management.js').hash_file('sha256',__DIR__.'/../../public/assets/css/team-management.css')),0,12);
        $this->view('employee/team/management',$data);
    }

    public function schedulePdf()
    {
        header('Cache-Control: private, no-store');
        try {
            $query=[];foreach(['start_date','days','layout'] as $key){if(!isset($_GET[$key])||!is_string($_GET[$key]))return $this->json(['success'=>false],422);$query[$key]=$_GET[$key];}
            $r=$this->team->schedulePdf($this->shop(),$query);
            if(empty($r['success']))return $this->json(['success'=>false],in_array($r['error']??0,[401,403,404,422],true)?$r['error']:503);
            return new \Symfony\Component\HttpFoundation\Response($r['data'],200,['Content-Type'=>'application/pdf','Cache-Control'=>'private, no-store','Content-Disposition'=>'attachment; filename="team-schedule.pdf"']);
        }catch(\Throwable $e){return $this->json(['success'=>false],self::status($e));}
    }
    public function assign($id)
    {
        header('Cache-Control: private, no-store');
        try {
            $data=$this->getJson(Request::createFromGlobals());
            if (!FranchiseCsrf::validate($data['csrf'] ?? null)) throw new RuntimeException('csrf',403);
            $this->team->assign($this->shop(),(int)$id,$data);
            // Always provide JSON to the browser, including when upstream returned 204.
            return $this->json(['success'=>true],200);
        } catch (\Throwable $error) {
            $status=self::status($error);
            $reason=in_array($error->getMessage(),['csrf','assignment_conflict','invalid_workstations','employee_not_found','employee_inactive'],true)
                ? $error->getMessage() : 'unavailable';
            return $this->json(['success'=>false,'reason'=>$reason],$status);
        }
    }

    private function shop(): int
    {
        $user=GlobalRegistry::get('user');
        $shop=is_object($user) && method_exists($user,'getIdShop') ? (int)$user->getIdShop() : 0;
        if ($shop<1) throw new RuntimeException('access',403);
        return $shop;
    }

    private static function status(\Throwable $error): int
    {
        return in_array($error->getCode(),[401,403,404,409,422,503],true) ? $error->getCode() : 503;
    }
}
