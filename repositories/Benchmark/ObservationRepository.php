<?php

namespace App\User\Repositories\Benchmark;

use App\User\Core\ApiClient;
use App\User\Models\Benchmark\CompetitorModel;
use App\User\Models\Benchmark\CompetitorObservationModel;
use App\User\Models\Marketing\MarketingMaterialModel;
use App\User\Models\Marketing\MarketingMaterialTypeModel;

class ObservationRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function insert($shopId, $competitorId, $data)
    {
        return $this->apiClient->post("/shops/$shopId/benchmarks/competitors/$competitorId/observations", $data);
    }

    public function getLast($shopId, $competitorId)
    {
        return $this->apiClient->get("/shops/$shopId/benchmarks/competitors/$competitorId/observations/last");
    }

    public function delete($shopId, $observationId)
    {
        return $this->apiClient->delete("/shops/$shopId/benchmarks/observations/$observationId");
    }

    public function getById($shopId, $observationId, $include = [])
    {
        $queryStr = $include ? "?include=" . implode(",", $include) : "";

        $response = $this->apiClient->get("/shops/$shopId/benchmarks/observations/$observationId{$queryStr}");
        return $response['data'] ? new CompetitorObservationModel($response['data']) : null;
    }

    public function getByCompetitorId($shopId, $competitorId, $include = [])
    {
        $queryStr = $include ? "?include=" . implode(",", $include) : "";

        $response = $this->apiClient->get("/shops/$shopId/benchmarks/competitors/$competitorId/observations{$queryStr}");

        $data = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $data[] = new CompetitorObservationModel($obj);
            }
        }

        return $data;
    }

}