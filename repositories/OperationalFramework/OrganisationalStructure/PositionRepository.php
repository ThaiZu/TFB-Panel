<?php
namespace App\User\Repositories\OperationalFramework\OrganisationalStructure;

use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\OrganisationalStructure\PositionModel;

class PositionRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {}

    /**
     * Pobiera wszystkie stanowiska z ich poziomami i wymaganymi kompetencjami.
     */
    public function getAll(array $include = []): array
    {
        $queryStr = !empty($include) ? '?include=' . urlencode(implode(',', $include)) : '';
        $response = $this->apiClient->get("/positions{$queryStr}");

        $objects = [];
        if (isset($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new PositionModel($item);
            }
        }
        return $objects;
    }

    public function getByAppType(string $appType, array $include = []): array
    {
        $queryStr = '?app_type=' . urlencode($appType);
        if (!empty($include)) {
            $queryStr .= '&include=' . urlencode(implode(',', $include));
        }

        $response = $this->apiClient->get("/positions{$queryStr}");
        $objects = [];

        if (isset($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new PositionModel($item);
            }
        }

        return $objects;
    }

    public function getById(int $id, array $include = []): ?PositionModel
    {
        $queryStr = !empty($include) ? '?include=' . urlencode(implode(',', $include)) : '';
        $response = $this->apiClient->get("/positions/{$id}{$queryStr}");

        return isset($response['data']) ? new PositionModel($response['data']) : null;
    }

    /**
     * Przypisuje stanowisko (i opcjonalnie poziom) do pracownika.
     */
    public function assignToEmployee(int $employeeId, int $positionId, ?int $levelId): array
    {
        return $this->apiClient->put("/employees/{$employeeId}/positions", [
            'position_id' => $positionId,
            'level_id'    => $levelId,
        ]);
    }

    /**
     * Odpina stanowisko od pracownika.
     */
    public function unassignFromEmployee(int $employeeId, int $positionId): array
    {
        return $this->apiClient->delete("/employees/{$employeeId}/positions/{$positionId}");
    }
}

