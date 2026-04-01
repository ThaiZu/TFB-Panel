<?php

namespace App\User\Controllers\Employee;

use App\User\Controllers\Controller;
use App\User\Services\Employee\EmployeeEvaluationService;
use Symfony\Component\HttpFoundation\Request;

class EmployeeEvaluationController extends Controller
{
    public function __construct(
        private EmployeeEvaluationService $evaluationService
    ) {}

    /**
     * GET /ajax/employees/{id}/evaluations
     * Query: date, date_from, date_to
     */
    public function ajaxListByEmployee(int $id)
    {
        $filters = array_filter([
            'date'      => $_GET['date']      ?? null,
            'date_from' => $_GET['date_from'] ?? null,
            'date_to'   => $_GET['date_to']   ?? null,
        ]);

        $evaluations = $this->evaluationService->listByEmployee($id, $filters);

        $data = array_map(fn($e) => [
            'id'             => $e->getId(),
            'id_schedule'    => $e->getIdSchedule(),
            'id_employee'    => $e->getIdEmployee(),
            'employee_name'  => $e->getEmployeeName(),
            'evaluated_date' => $e->getEvaluatedDate(),
            'start_hour'     => $e->getStartHour(),
            'end_hour'       => $e->getEndHour(),
            'rating'         => $e->getRating(),
            'stars'          => $e->getStars(),
            'note'           => $e->getNote(),
            'created_at'     => $e->getCreatedAt(),
            'updated_at'     => $e->getUpdatedAt(),
        ], $evaluations);

        return $this->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /ajax/employees/schedule/{id}/evaluation
     * Pobiera ocenę dla konkretnego wpisu harmonogramu.
     */
    public function ajaxGetBySchedule(int $id)
    {
        $evaluation = $this->evaluationService->getBySchedule($id);

        if (!$evaluation) {
            return $this->json(['success' => true, 'data' => null]);
        }

        return $this->json([
            'success' => true,
            'data'    => [
                'id'             => $evaluation->getId(),
                'id_schedule'    => $evaluation->getIdSchedule(),
                'id_employee'    => $evaluation->getIdEmployee(),
                'employee_name'  => $evaluation->getEmployeeName(),
                'evaluated_date' => $evaluation->getEvaluatedDate(),
                'start_hour'     => $evaluation->getStartHour(),
                'end_hour'       => $evaluation->getEndHour(),
                'rating'         => $evaluation->getRating(),
                'stars'          => $evaluation->getStars(),
                'note'           => $evaluation->getNote(),
                'created_at'     => $evaluation->getCreatedAt(),
                'updated_at'     => $evaluation->getUpdatedAt(),
            ],
        ]);
    }

    /**
     * POST /ajax/employees/schedule/{id}/evaluation
     * Body: { rating: int(1-5), note?: string }
     */
    public function ajaxUpsert(int $id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data) || !isset($data['rating'])) {
            return $this->json(['success' => false, 'message' => 'Brak wymaganych danych (rating).'], 400);
        }

        $rating = (int)$data['rating'];
        if ($rating < 1 || $rating > 5) {
            return $this->json(['success' => false, 'message' => 'Ocena musi być z zakresu 1–5.'], 422);
        }

        $payload = [
            'rating' => $rating,
            'note'   => $data['note'] ?? null,
        ];

        $resp = $this->evaluationService->upsert($id, $payload);

        return $this->json([
            'success' => $resp['success'] ?? false,
            'data'    => $resp['data']    ?? null,
            'message' => $resp['message'] ?? null,
        ]);
    }
}

