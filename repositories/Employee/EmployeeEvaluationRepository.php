<?php

namespace App\User\Repositories\Employee;

use App\User\Core\ApiClient;
use App\User\Models\Employee\EmployeeEvaluationModel;

class EmployeeEvaluationRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera oceny pracownika z opcjonalnym filtrem dat.
     *
     * @return EmployeeEvaluationModel[]
     */
    public function listByEmployee(int $idEmployee, array $filters = []): array
    {
        $query    = http_build_query(array_filter($filters));
        $endpoint = "/employees/{$idEmployee}/evaluations" . ($query ? "?{$query}" : '');

        $response = $this->apiClient->get($endpoint);

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new EmployeeEvaluationModel($item);
            }
        }

        return $objects;
    }

    /**
     * Pobiera ocenę powiązaną z konkretnym wpisem harmonogramu.
     */
    public function getBySchedule(int $idSchedule): ?EmployeeEvaluationModel
    {
        $response = $this->apiClient->get("/schedule/{$idSchedule}/evaluation");

        if (!empty($response['data']) && is_array($response['data'])) {
            return new EmployeeEvaluationModel($response['data']);
        }

        return null;
    }

    /**
     * Pobiera oceny dla całego sklepu w zakresie dat.
     *
     * @return EmployeeEvaluationModel[]
     */
    public function listByShop(int $idShop, array $filters = []): array
    {
        $query    = http_build_query(array_filter($filters));
        $endpoint = "/shops/{$idShop}/evaluations" . ($query ? "?{$query}" : '');

        $response = $this->apiClient->get($endpoint);

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new EmployeeEvaluationModel($item);
            }
        }

        return $objects;
    }

    /**
     * Tworzy lub aktualizuje ocenę dla wpisu harmonogramu (upsert).
     */
    public function upsert(int $idSchedule, array $payload): array
    {
        return $this->apiClient->post("/schedule/{$idSchedule}/evaluation", $payload);
    }

    /**
     * Pobiera podsumowanie ocen dla wszystkich pracowników sklepu.
     * Zwraca mapę: [ id_employee => [ avg_rating, eval_count, last_eval_date, has_notes ] ]
     */
    public function getSummaryByShop(int $idShop): array
    {
        $response = $this->apiClient->get("/shops/{$idShop}/employees/evaluation-summary");
        return $response['data'] ?? [];
    }

    /**
     * Usuwa ocenę po id.
     */
    public function delete(int $id): array
    {
        return $this->apiClient->delete("/evaluations/{$id}");
    }
}

