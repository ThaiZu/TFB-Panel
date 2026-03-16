<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandNewProductModel;

/**
 * Repository for demand_new_product table
 */
class DemandNewProductRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Get new product details for a demand
     */
    public function getByDemandId(int $demandId): ?DemandNewProductModel
    {
        $response = $this->apiClient->get("/demands/{$demandId}/new-product");

        if (isset($response['data']) && is_array($response['data'])) {
            return new DemandNewProductModel($response['data']);
        }

        return null;
    }

    /**
     * Create new product details for a demand
     */
    public function create(int $demandId, array $fields): array
    {
        return $this->apiClient->post("/demands/{$demandId}/new-product", $fields);
    }

    /**
     * Update new product details
     */
    public function update(int $demandId, array $fields): array
    {
        return $this->apiClient->patch("/demands/{$demandId}/new-product", $fields);
    }
}

