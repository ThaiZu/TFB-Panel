<?php
namespace App\User\Repositories;

use App\User\Models\EmployeeModel;
use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;

class ReportRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data){
        $response = $this->apiClient->post("/employees", $data);

        return $response;
    }

    public function getSalesDailyReportPDF($date, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/daily?date=$date", false);
    }

    public function getSalesDailyReportPDFNew($date, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/daily/new?date=$date", false);
    }

    public function getSalesDailyReportDocumentCSV($date, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/daily/csv?date=$date", false);
    }

    public function getDailyCashFlowCSV($date, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/daily/cash-flow/csv?date=$date", false);
    }

    public function getRangeCashFlowCSV($dateFrom, $dateTo, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/cash-flow/csv?date_from=$dateFrom&date_to=$dateTo", false);
    }

    public function getRangeCashFlowCSVSplitted($dateFrom, $dateTo, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/cash-flow/splitted/csv?date_from=$dateFrom&date_to=$dateTo", false);
    }

    public function getSalesMargeReportPDF($dateFrom, $dateTo, $idShop)
    {
        return $this->apiClient->get("/shops/{$idShop}/reports/sales/marge?date_from=$dateFrom&date_to=$dateTo", false);
    }

    public function getSalesMargeReportCSV($dateFrom, $dateTo, $idShop)
    {
        return $this->apiClient->get("/shops/{$idShop}/reports/sales/marge/csv?date_from=$dateFrom&date_to=$dateTo", false);
    }

    public function getSalesMonthYearReportPDF($year, $month, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/monthly?month_year={$year}-{$month}", false);
    }


    public function getSalesMonthYearReportPDFNew($year, $month, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/monthly/new?month_year={$year}-{$month}", false);
    }

    public function getMonthlyPaymentBreakdown(string $yearMonth, int $shopId): array
    {
        $query = http_build_query(['month_year' => $yearMonth]);
        return $this->apiClient->get("/shops/{$shopId}/reports/sales/monthly/payment-breakdown?{$query}", false);
    }

    public function getSalesMonthYearReportCSV($year, $month, $id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/reports/sales/monthly/csv?month_year={$year}-{$month}", false);
    }

    public function getOriginalPeriodLaterCorrections($dateFrom, $dateTo, $idShop)
    {
        $query = http_build_query([
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);

        return $this->apiClient->get("/shops/{$idShop}/reports/sales/original-period-later-corrections?{$query}");
    }

    public function getProductionPlanningProductsPdf($dateFrom, $dateTo, array $weekDays, $idShop)
    {
        $query = http_build_query([
            "date_from" => $dateFrom,
            "date_to" => $dateTo,
            "week_days" => implode(",", $weekDays),
        ]);

        return $this->apiClient->get("/shops/{$idShop}/reports/sales/production-planning/products/pdf?{$query}", false);
    }

}
