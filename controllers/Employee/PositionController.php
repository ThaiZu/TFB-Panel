<?php
namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\EmployeeService;
use App\User\Services\OperationalFramework\OrganisationalStructure\PositionLevelService;
use App\User\Services\OperationalFramework\OrganisationalStructure\PositionService;
use Symfony\Component\HttpFoundation\Request;

class PositionController extends Controller
{
    public function __construct(
        private PositionService $positionService,
        private PositionLevelService $positionLevelService,
        private EmployeeService $employeeService
    ) {}

    #[Route('GET', '/employees/{id:\d+}/positions')]
    public function overview($id)
    {
        $positions = $this->positionService->getAll(['levels']);
        $levels = $this->positionLevelService->getAll(['competencies', 'requirements']);
        $data['positions'] = $this->positionLevelService->assignCompetenciesToPositionLevels($positions, $levels);
        $data['employee']  = $this->employeeService->getById($id, ['competencies', 'positions']);
        $this->view("employee/position/overview", $data);
    }

    #[Route('GET', '/ajax/employees/{id:\d+}/position-levels')]
    public function ajaxGetPositionLevels($id)
    {
        $positions = $this->positionService->getByAppType('EMPLOYEE', ['levels']);
        $employee = $this->employeeService->getById($id, ['positions']);
        $assignedLevelIdsByPosition = [];

        if ($employee) {
            foreach ($employee->getPositions() as $position) {
                $assignedLevelIdsByPosition[$position->getId()] = $position->getLevelId();
            }
        }

        return $this->json([
            'positions' => $positions,
            'assigned_level_ids_by_position' => $assignedLevelIdsByPosition,
        ]);
    }

    #[Route('PUT', '/ajax/employees/{id:\d+}/positions')]
    public function ajaxAssign($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        $positionId = (int)($data['position_id'] ?? 0);
        $levelId    = isset($data['level_id']) && $data['level_id'] ? (int)$data['level_id'] : null;

        if (!$positionId) {
            return $this->json(['success' => false, 'message' => 'Missing position_id'], 400);
        }

        $resp = $this->positionService->assignToEmployee((int)$id, $positionId, $levelId);
        return $this->json($resp, $resp['code'] ?? 200);
    }

    #[Route('DELETE', '/ajax/employees/{id:\d+}/positions/{positionId:\d+}')]
    public function ajaxUnassign($id, $positionId)
    {
        $resp = $this->positionService->unassignFromEmployee((int)$id, (int)$positionId);
        $success = (bool)($resp['success'] ?? false);
        return $this->json(['success' => $success, 'ok' => $success], $success ? 200 : 400);
    }
}


