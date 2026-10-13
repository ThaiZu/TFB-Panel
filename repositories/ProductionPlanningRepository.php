<?php

namespace App\User\Repositories;

use App\User\Core\ApiClient;

class ProductionPlanningRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {
    }

    public function getOverview(int $idShop, string $dateFrom, string $dateTo, array $weekDays = [], bool $useDayparts = true): array
    {
        $query = http_build_query([
            "date_from" => $dateFrom,
            "date_to" => $dateTo,
            "week_days" => implode(",", $weekDays),
            "use_dayparts" => $useDayparts ? 1 : 0,
        ]);

        $response = $this->apiClient->get("/shops/" . $idShop . "/statistics/production-planning?" . $query);

        return $response["data"] ?? [];
    }

    public function getRawPlanogramCSV($shopId, $dateFrom, $dateTo): array
    {

        return $this->apiClient->get("/shops/{$shopId}/production/raw-planogram/csv?date_from={$dateFrom}&date_to={$dateTo}", false);
    }
}
