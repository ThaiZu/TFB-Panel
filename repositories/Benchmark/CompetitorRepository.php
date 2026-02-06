<?php

namespace App\User\Repositories\Benchmark;

use App\User\Core\ApiClient;
use App\User\Models\Benchmark\CompetitorModel;
use App\User\Models\Marketing\MarketingMaterialModel;
use App\User\Models\Marketing\MarketingMaterialTypeModel;

class CompetitorRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getByShop($shopId, $include = [])
    {
        $queryStr = $include ? "?include=" . implode(",", $include) : "";

        $response = $this->apiClient->get("/shops/$shopId/benchmarks/competitors{$queryStr}");
        $objects = [];

        if (isset($response['data'])) {
            foreach ($response['data'] as $object) {
                $objects[] = new CompetitorModel($object);
            }
        }

        return $objects;
    }

    public function insert($shopId, $data)
    {
        return $this->apiClient->post("/shops/$shopId/benchmarks/competitors", $data);
    }

    public function patch($shopId, $competitorId, $data)
    {
        return $this->apiClient->patch("/shops/$shopId/benchmarks/competitors/$competitorId", $data);
    }

    public function delete($shopId, $competitorId)
    {
        return $this->apiClient->delete("/shops/$shopId/benchmarks/competitors/$competitorId");
    }

    public function getById($shopId, $competitorId, $include = [])
    {
        $response = $this->apiClient->get("/shops/$shopId/benchmarks/competitors/$competitorId");
        return $response['data'] ? new CompetitorModel($response['data']) : null;
    }

}