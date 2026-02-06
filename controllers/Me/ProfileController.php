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
    )
    {
    }

    #[Route('GET', '/me')]
    public function overview()
    {
        $data['me'] = $this->employeeService->getById(\GlobalRegistry::get('user')->getId(), ['positions', 'competencies']);
        $data['shop'] = $this->shopService->getCurrent();

        $this->view('me/overview', $data);
    }

    #[Route('PATCH', '/me')]
    public function ajaxUpdate()
    {
        
    }
}