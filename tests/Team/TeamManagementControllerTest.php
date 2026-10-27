<?php
declare(strict_types=1);
require __DIR__.'/../../public/vendor/autoload.php';
require_once __DIR__.'/../../core/FranchiseCsrf.php';
require_once __DIR__.'/../../core/GlobalRegistry.php';
require_once __DIR__.'/../../services/Employee/TeamManagementService.php';
require_once __DIR__.'/../../controllers/Employee/TeamManagementController.php';
$team=new class extends App\User\Services\Employee\TeamManagementService {
    public array $writes=[];
    public function __construct() {}
    public function assign(int $shop,int $employee,array $data): array { $this->writes[]=[$shop,$employee,$data]; return ['success'=>true]; }
};
$employees=new class extends App\User\Services\EmployeeService { public function __construct() {} };
$shops=new class extends App\User\Services\ShopService { public function __construct() {} };
$controller=new class($team,$employees,$shops) extends App\User\Controllers\Employee\TeamManagementController {
    public array $payload=[];
    protected function getJson(Symfony\Component\HttpFoundation\Request $request): array { return $this->payload; }
};
GlobalRegistry::set('user',new class { public function getIdShop(): int { return 7; } });
$csrf=App\User\Core\FranchiseCsrf::token();
$controller->payload=['csrf'=>'wrong','workstation_ids'=>[]];
$response=$controller->assign(10);
if ($response->getStatusCode()!==403 || $team->writes) throw new RuntimeException('CSRF must reject before write');
$controller->payload=['csrf'=>$csrf,'id_shop'=>999,'shop_id'=>999,'workstation_ids'=>[1],'expected_workstation_ids'=>[]];
$response=$controller->assign(10);
$response->prepare(Symfony\Component\HttpFoundation\Request::create('/','PUT'));
if ($response->getStatusCode()!==200 || json_decode($response->getContent(),true)!==['success'=>true] || $team->writes[0][0]!==7) throw new RuntimeException('Shop must come from logged-in context and response retain JSON');
GlobalRegistry::set('user',null);
$response=$controller->assign(10);
if ($response->getStatusCode()!==403 || count($team->writes)!==1) throw new RuntimeException('Missing shop must reject before write');
echo "PASS: CSRF, logged-in shop scope, missing shop and prepared JSON response\n";
