<?php
namespace App\User\Controllers\Employee;
use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\ScheduleService;
use Symfony\Component\HttpFoundation\Request;

class ScheduleController extends Controller
{

    public function __construct(
        private ScheduleService $scheduleService
    )
    {
    }

    #[Route('GET', '/employees/schedule')]
    public function show()
    {
        $this->view("franchise/schedule", []);
    }

    #[Route('POST', '/ajax/employees/schedule')]
    public function ajaxInsert()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->scheduleService->insert($data);
        return $this->json($resp, $resp['code']);
    }

    #[Route('DELETE', '/ajax/employees/schedule/{id:\d+}')]
    public function ajaxDelete($id)
    {
        $resp = $this->scheduleService->delete($id);
        return $this->json($resp);
    }

    #[Route('PATCH', '/ajax/employees/schedule/{id:\d+}')]
    public function ajaxUpdate($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $resp = $this->scheduleService->patch($id, $data);
        return $this->json($resp);
    }

    #[Route('GET', '/ajax/employees/schedule')]
    public function ajaxGet()
    {
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo = $_GET['date_to'] ?? null;

        $resp = $this->scheduleService->getEmployeesScheduleBetweenDates($dateFrom, $dateTo);
        return $this->json($resp);
    }

}