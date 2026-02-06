<?php

namespace App\User\Repositories\Benchmark;

use App\User\Core\ApiClient;
use App\User\Models\Benchmark\CompetitorModel;
use App\User\Models\Marketing\MarketingMaterialModel;
use App\User\Models\Marketing\MarketingMaterialTypeModel;

class ObservationItemRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function insert($shopId, $competitorId, $observationId, $data)
    {
        return $this->apiClient->post("/shops/{$shopId}/benchmarks/competitors/$competitorId/observations/{$observationId}/items", $data);
    }

    public function patch($shopId, $observationId, $itemId, $data)
    {
        return $this->apiClient->patch("/shops/{$shopId}/benchmarks/observations/{$observationId}/items/{$itemId}", $data);
    }

    public function delete($shopId, $observationId, $itemId)
    {
        return $this->apiClient->delete("/shops/{$shopId}/benchmarks/observations/{$observationId}/items/{$itemId}");
    }


}