<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandSocialMediaModel;

/**
 * Repository for demand_social_media table
 */
class DemandSocialMediaRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Get social media details for a demand
     */
    public function getByDemandId(int $demandId): ?DemandSocialMediaModel
    {
        $response = $this->apiClient->get("/demands/{$demandId}/social-media");

        if (isset($response['data']) && is_array($response['data'])) {
            return new DemandSocialMediaModel($response['data']);
        }

        return null;
    }

    /**
     * Create social media details for a demand
     */
    public function create(int $demandId, array $fields): array
    {
        return $this->apiClient->post("/demands/{$demandId}/social-media", $fields);
    }

    /**
     * Update social media details
     */
    public function update(int $demandId, array $fields): array
    {
        return $this->apiClient->patch("/demands/{$demandId}/social-media", $fields);
    }
}

