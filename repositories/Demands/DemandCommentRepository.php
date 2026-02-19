<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandCommentModel;

class DemandCommentRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function listByDemand(int $demandId): array
    {
        $response = $this->apiClient->get("/demands/{$demandId}/comments");

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new DemandCommentModel($item);
            }
        }

        return $objects;
    }

    public function add(int $demandId, array $payload): array
    {
        return $this->apiClient->post("/demands/{$demandId}/comments", $payload);
    }
}
