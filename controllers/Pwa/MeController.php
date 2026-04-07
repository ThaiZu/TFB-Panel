<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\EmployeeService;
use App\User\Services\ShopService;
use GlobalRegistry;

class MeController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService,
        private ShopService $shopService
    ) {}

    public function index(): void
    {
        $userId = GlobalRegistry::get('user')?->getId();

        $data['me']   = $userId ? $this->safeFetch(
            [$this->employeeService, 'getById'],
            $this->errors,
            [$userId, ['positions', 'competencies']],
            null
        ) : null;

        $data['shop']           = $this->safeFetch([$this->shopService, 'getCurrent'], $this->errors, [], null);
        $data['pwa_active_nav'] = 'me';

        $this->view('pwa/me/index', $data);
    }
}
