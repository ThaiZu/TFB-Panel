<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class InvoicePeriodTransferReportRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function getMonthlySummary(string $monthYear, int $idShop): array
    {
        $query = http_build_query(['month_year' => $monthYear]);
        return $this->apiClient->get("/shops/{$idShop}/reports/sales/monthly/invoice-period-transfers?{$query}");
    }

    public function getMonthlyDocument(string $monthYear, string $direction, int $idShop): array
    {
        $query = http_build_query([
            'month_year' => $monthYear,
            'direction' => $direction,
        ]);

        return $this->apiClient->get("/shops/{$idShop}/reports/sales/monthly/invoice-period-transfers/document?{$query}", false);
    }
}
