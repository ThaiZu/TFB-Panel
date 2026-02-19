<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandStatusHistoryModel;

class DemandStatusHistoryRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function listByDemand(int $demandId): array
    {
        $response = $this->apiClient->get("/demands/{$demandId}/status-history");

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new DemandStatusHistoryModel($item);
            }
        }

        return $objects;
    }
}
