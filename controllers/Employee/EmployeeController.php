<?php
namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Core\ApiClient;
use App\User\Core\FranchiseCsrf;
use App\User\Models\EmployeeModel;
use App\User\Routing\Route;
use App\User\Services\Employee\EmployeeSections;
use App\User\Services\EmployeeService;
use App\User\Services\EmployeeRoleService;
use App\User\Services\ShopDashboard\ShopDashboard;
use App\User\Services\ShopService;
use Symfony\Component\HttpFoundation\Request;

class EmployeeController extends Controller
{
    public function __construct(
        private EmployeeService     $employeeService,
        private EmployeeRoleService $employeeRoleService,
        private ShopService         $shopService,
        private EmployeeSections    $employeeSections,
        private ApiClient           $apiClient
    ) {}

    #[Route('GET', '/employees')]
    public function overview()
    {
        $data['employees']   = $this->employeeService->getAll(['positions']);
        if (($_GET['phone_issues'] ?? '') === '1') $data['employees'] = array_values(array_filter($data['employees'], fn($employee) => $employee->hasPhoneIssue()));
        $data['shop']        = $this->shopService->getCurrent();
        $data['workstations'] = $this->employeeService->getWorkstations();
        $this->view("employee/overview", $data);
    }

    #[Route('GET', '/ajax/employees/phone-issues')]
    public function phoneIssues()
    {
        $result = $this->employeeService->phoneIssues();
        return $this->json($result, $result['code']);
    }

    /** The section of each workstation, read only when the list is grouped by section. */
    #[Route('GET', '/ajax/employees/sections')]
    public function sections()
    {
        try {
            $shop = (int)\GlobalRegistry::get('user')->getIdShop();
            return $this->json(['success' => true, 'sections' => (object)$this->employeeSections->forShop($shop)]);
        } catch (\Throwable $error) {
            error_log('Employee sections: ' . $error->getMessage());
            return $this->json(['success' => false], in_array($error->getCode(), [401, 403], true) ? $error->getCode() : 503);
        }
    }

    #[Route('GET', '/employees/{id:\d+}')]
    public function show($id)
    {
        $data['employee'] = $this->employeeService->getById($id, ['positions', 'workstations']);

        $data['shop']     = $this->shopService->getCurrent();
        $data['roles']    = $this->employeeRoleService->getAll();
        $this->view("employee/show", $data);
    }

    /** The yearly report of a person: record, evaluations, hours and, for a seller, the sales. The figures come from person_report.php. */
    #[Route('GET', '/employees/{id:\d+}/report')]
    public function report($id): void
    {
        header('Cache-Control: private, no-store');
        $employee = $this->reportedEmployee((int)$id);
        if (!$employee) {
            header('Location: ' . ROOT . '/employees', true, 302);
            return;
        }
        $this->view('employee/report', [
            'employee' => $employee,
            // The report stops at the last finished day.
            'last_day' => date('Y-m-d', strtotime('yesterday')),
            'csrf' => FranchiseCsrf::token(),
            'asset_version' => substr(hash_file('sha256', __DIR__ . '/../../public/assets/js/employee-report.js'), 0, 12),
        ]);
    }

    /** The same report as a file. */
    #[Route('GET', '/employees/{id:\d+}/report/pdf')]
    public function reportPdf($id)
    {
        header('Cache-Control: private, no-store');
        $employee = $this->reportedEmployee((int)$id);
        if (!$employee) return $this->json(['error' => 'employe_inconnu'], 404);
        ShopDashboard::open($this->apiClient, (int)$employee->getIdShop(), null);
        $error = ShopDashboard::sendPersonReport($employee, (int)($_GET['year'] ?? 0), (string)\GlobalRegistry::get('lang_code'));
        return $this->json($error, http_response_code() ?: 502);
    }

    /** The person with the whole record, only when it belongs to the shop of the session. */
    private function reportedEmployee(int $id): ?EmployeeModel
    {
        $employee = $this->employeeService->getById($id, ['positions', 'workstations', 'competencies']);
        return $employee && (int)$employee->getId() === $id && (int)$employee->getIdShop() === (int)\GlobalRegistry::get('user')->getIdShop() ? $employee : null;
    }

    #[Route('GET', '/employees/new')]
    public function create()
    {
        $data['shop'] = $this->shopService->getCurrent();
        $data['workstations'] = $this->employeeService->getWorkstations();

        $this->view("employee/new", $data);
    }

    #[Route('POST', '/ajax/employees')]
    public function ajaxInsert()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            return $this->json(['success' => false, 'message' => 'No data'], 400);
        }

        $resp = $this->employeeService->insert($data);
        return $this->json($resp, $resp['code'] ?? 200);
    }

    #[Route('GET', '/employees/{id:\d+}/edit')]
    public function edit($id)
    {
        $data['employee'] = $this->employeeService->getById($id);
        $data['shop']     = $this->shopService->getCurrent();
        $data['workstations'] = $this->employeeService->getWorkstations();

        $this->view("employee/edit", $data);
    }

    #[Route('PATCH', '/ajax/employees/{id:\d+}')]
    public function ajaxUpdate($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            return $this->json(['success' => false, 'message' => 'No data'], 400);
        }

        $resp = $this->employeeService->patch($id, $data);
        return $this->json($resp, $resp['code'] ?? 200);
    }

    /**
     * Zmiana statusu aktywności pracownika (soft_delete).
     * PATCH /ajax/employees/{id}/status   body: { soft_delete: 0|1 }
     */
    #[Route('PATCH', '/ajax/employees/{id:\d+}/status')]
    public function ajaxUpdateStatus($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (!isset($data['soft_delete'])) {
            return $this->json(['success' => false, 'message' => 'Missing soft_delete field'], 400);
        }

        $payload = ['soft_delete' => (int)$data['soft_delete']];
        $resp    = $this->employeeService->patch($id, $payload);
        return $this->json($resp, $resp['code'] ?? 200);
    }

    /**
     * Zmiana statusu aktywności pracownika (soft_delete).
     * PATCH /ajax/employees/{id}/status   body: { soft_delete: 0|1 }
     */
    #[Route('GET', '/ajax/employees')]
    public function ajaxGet()
    {
        $resp    = $this->employeeService->getAll();
        return $this->json($resp);
    }
}

