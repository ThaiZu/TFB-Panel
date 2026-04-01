<?php

namespace App\User\Services\Employee;

use App\User\Models\Employee\EmployeeEvaluationModel;
use App\User\Repositories\Employee\EmployeeEvaluationRepository;

class EmployeeEvaluationService
{
    public function __construct(
        private EmployeeEvaluationRepository $evaluationRepository
    ) {}

    /**
     * @return EmployeeEvaluationModel[]
     */
    public function listByEmployee(int $idEmployee, array $filters = []): array
    {
        return $this->evaluationRepository->listByEmployee($idEmployee, $filters);
    }

    public function getBySchedule(int $idSchedule): ?EmployeeEvaluationModel
    {
        return $this->evaluationRepository->getBySchedule($idSchedule);
    }

    /**
     * @return EmployeeEvaluationModel[]
     */
    public function listByShop(int $idShop, array $filters = []): array
    {
        return $this->evaluationRepository->listByShop($idShop, $filters);
    }

    /**
     * Oceniający pobierany z GlobalRegistry — logika tożsamości należy do panelu.
     */
    public function upsert(int $idSchedule, array $payload): array
    {
        return $this->evaluationRepository->upsert($idSchedule, $payload);
    }

    /**
     * Zwraca mapę podsumowań ocen dla całego sklepu: [ id_employee => summary ]
     */
    public function getSummaryByShop(int $idShop): array
    {
        return $this->evaluationRepository->getSummaryByShop($idShop);
    }

    public function delete(int $id): array
    {
        return $this->evaluationRepository->delete($id);
    }
}

