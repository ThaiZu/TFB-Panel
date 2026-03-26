<?php
namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\EmployeeService;
use Symfony\Component\HttpFoundation\Request;

class EmployeeController extends Controller
{


    public function __construct(
        private EmployeeService $employeeService
    )
    {}

    #[Route('GET', '/employees')]
    public function overview()
    {
        $data['employees'] = $this->employeeService->getAll();

        $this->view("employee/overview", $data);
    }

    #[Route('GET', '/employees/{id:\d+}')]
    public function show($id)
    {
        $data['employee'] = $this->employeeService->getById($id, ['positions']);

        $this->view("employee/show", $data);
    }


    #[Route('GET', '/employees/new')]
    public function create()
    {
        $data['production_areas'] = $this->employeeService->getProductionAreas();

        $this->view("employee/new", $data);
    }
    #[Route('POST', '/employees/new')]
    public function ajaxInsert()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->employeeService->insert($data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('GET', '/employees/{id:\d+}/edit')]
    public function update()
    {
        $data['production_areas'] = $this->employeeService->getProductionAreas();

        $this->view("employee/new", $data);
    }
    #[Route('PATCH', '/employees/{id:\d+}/edit')]
    public function ajaxUpdate()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->employeeService->patch($id, $data);
        return $this->json($resp, $resp['code']);
    }

}