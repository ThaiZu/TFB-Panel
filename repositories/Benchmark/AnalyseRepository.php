<?php

namespace App\User\Repositories\Benchmark;

use App\User\Core\ApiClient;
use App\User\Models\Benchmark\Analysis\MyProductRowModel;
use App\User\Models\Benchmark\Analysis\MyProductsAnalysisResponseModel;
use App\User\Models\Benchmark\Analysis\MyProductsKpiModel;
use App\User\Models\Benchmark\Analysis\MyProductCompetitorBreakdownRowModel;

class AnalyseRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function getMyProductAnalyse(int $shopId, string $dateFrom, string $dateTo): MyProductsAnalysisResponseModel
    {
        $query = http_build_query([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]);

        $response = $this->apiClient->get("/shops/{$shopId}/benchmarks/analysis/my-products?{$query}");
        $data = $response['data'] ?? [];

        // KPI jest obiektem (bo w API już robisz $kpiRows[0] ?? [])
        $kpi = MyProductsKpiModel::fromArray(is_array($data['kpi'] ?? null) ? $data['kpi'] : []);

        $products = [];
        $rows = $data['products'] ?? [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $products[] = MyProductRowModel::fromArray($row);
            }
        }

        return new MyProductsAnalysisResponseModel($kpi, $products);
    }

    /**
     * Breakdown: lista wierszy [product_id x competitor_id]
     * Zwracamy array modeli (KISS).
     */
    public function getBreakdownByCompetitorAndProduct(int $shopId, string $dateFrom, string $dateTo): array
    {
        $query = http_build_query([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]);

        $response = $this->apiClient->get("/shops/{$shopId}/benchmarks/analysis/my-products/competitors?{$query}");
        $data = $response['data'] ?? [];

        $breakdownModels = [];
        $rows = $data['breakdown'] ?? [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) continue;
                $breakdownModels[] = MyProductCompetitorBreakdownRowModel::fromArray($row);
            }
        }

        return $breakdownModels;
    }
}