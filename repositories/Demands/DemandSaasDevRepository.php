<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandSaasDevModel;

/**
 * Repository for demand_saas_dev table
 */
class DemandSaasDevRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Get SaaS dev details for a demand
     */
    public function getByDemandId(int $demandId): ?DemandSaasDevModel
    {
        $response = $this->apiClient->get("/demands/{$demandId}/saas-dev");

        if (isset($response['data']) && is_array($response['data'])) {
            return new DemandSaasDevModel($response['data']);
        }

        return null;
    }

    /**
     * Create SaaS dev details for a demand
     */
    public function create(int $demandId, array $fields): array
    {
        return $this->apiClient->post("/demands/{$demandId}/saas-dev", $fields);
    }

    /**
     * Update SaaS dev details
     */
    public function update(int $demandId, array $fields): array
    {
        return $this->apiClient->patch("/demands/{$demandId}/saas-dev", $fields);
    }
}

