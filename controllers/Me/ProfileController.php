<?php
namespace App\User\Controllers\Me;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\EmployeeService;
use App\User\Services\ShopService;

class ProfileController extends Controller
{

    public function __construct(
        private EmployeeService $employeeService,
        private ShopService $shopService,
        private \App\User\Services\AuthService $authService,
    )
    {
    }

    #[Route('GET', '/me')]
    public function overview()
    {
        $data['me'] = $this->employeeService->getById(\GlobalRegistry::get('user')->getId(), ['positions', 'competencies']);
        $data['shop'] = $this->shopService->getCurrent();

        $data['pin_csrf']=\App\User\Core\FranchiseCsrf::token();
        $data['pin_result']=$this->pinResult;
        $this->view('me/overview', $data);
    }

    private ?string $pinResult=null;
    #[Route('POST', '/me/pin')]
    public function changePin()
    {
        if (!\App\User\Core\FranchiseCsrf::validate($_POST['_csrf'] ?? null)) {
            http_response_code(403);$this->pinResult='csrf';
        } else {
            $result=$this->authService->changePin($_POST);
            $this->pinResult=($result['status'] ?? 0)===200 ? 'success' : match($result['error'] ?? '') {
                'PANEL_PIN_CURRENT_INVALID'=>'current','PANEL_PIN_INVALID'=>'invalid','PANEL_AUTH_LIMIT'=>'limit',default=>'unavailable',
            };
        }
        unset($_POST['current_pin'],$_POST['new_pin'],$_POST['pin_confirm']);
        $this->overview();
    }

    #[Route('PATCH', '/me')]
    public function ajaxUpdate()
    {
        
    }
}