<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandAttachmentModel;

class DemandAttachmentRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function listByDemand(int $demandId): array
    {
        $response = $this->apiClient->get("/demands/{$demandId}/attachments");

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new DemandAttachmentModel($item);
            }
        }

        return $objects;
    }

    public function add(int $demandId, array $files): array
    {
        return $this->apiClient->postMultipart(
            "/demands/{$demandId}/attachments",
            [],
            ['attachments' => $files]
        );
    }
}
