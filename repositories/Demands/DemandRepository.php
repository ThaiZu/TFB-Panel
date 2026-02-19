<?php

namespace App\User\Repositories\Demands;

use App\User\Core\ApiClient;
use App\User\Models\Demands\DemandModel;

class DemandRepository
{
    public function __construct(private ApiClient $apiClient) {}

    // ----------------------------------------------------------------
    // READ
    // ----------------------------------------------------------------

    /**
     * Fetch all demands (admin) or demands for a given shop (franchise).
     *
     * @param array $filters  Keys: status, type, search, pdv_name, page, per_page
     * @param int|null $shopId  Null = admin view (all); int = franchise view (scoped)
     */
    public function search(array $filters = [], ?int $shopId = null): array
    {
        $endpoint = $shopId
            ? "/shops/{$shopId}/demands"
            : "/demands";

        $response = $this->apiClient->where($endpoint, $filters);

        $objects = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $item) {
                $objects[] = new DemandModel($item);
            }
        }

        return $objects;
    }

    public function findById(int $id): ?DemandModel
    {
        $response = $this->apiClient->get("/demands/{$id}");

        if (isset($response['data']) && is_array($response['data'])) {
            return new DemandModel($response['data']);
        }

        return null;
    }

    /**
     * Summary statistics: total, new, in_progress, published etc.
     */
    public function stats(?int $shopId = null): array
    {
        $endpoint = $shopId
            ? "/shops/{$shopId}/demands/stats"
            : "/demands/stats";

        $response = $this->apiClient->get($endpoint);

        return $response['data'] ?? [];
    }

    // ----------------------------------------------------------------
    // WRITE
    // ----------------------------------------------------------------

    public function create(array $fields, array $files = []): array
    {
        if (!empty($files)) {
            return $this->apiClient->postMultipart('/demands', $fields, $files);
        }

        return $this->apiClient->post('/demands', $fields);
    }

    public function updateStatus(int $id, string $status, ?string $comment = null): array
    {
        return $this->apiClient->patch("/demands/{$id}/status", [
            'status'  => $status,
            'comment' => $comment,
        ]);
    }
}
