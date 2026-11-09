<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;

class Statistic extends Controller
{

    private $salesStatisticsService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->salesStatisticsService = $serviceFactory->createSalesStatisticsService();
    }

    public function index()
    {
    }

    public function sales($action = null, $id = null)
    {

        $query = $_GET;
        unset($query['url']);
        header('Location: ' . ROOT . '/statistics/sales' . ($query ? '?' . http_build_query($query) : ''), true, 302);
    }

    public function getProductGroupSalesStats($date)
    {
        $grouping = ($_GET['grouping'] ?? 'product') === 'portion' ? 'portion' : 'product';
        $response = $this->salesStatisticsService->getByProductGroupsSplitted($date, $grouping);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getGeneralSalesStats($date)
    {
        $response = $this->salesStatisticsService->getDailyComparison($date);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getEmployeeSalesStats($date)
    {
        $response = $this->salesStatisticsService->getEmployeeStats($date);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getHourlyDistribution($date)
    {
        $response = $this->salesStatisticsService->getHourlyDistribution($date);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getDailySummaryComparation($date)
    {
        $weekAgoDate = date('Y-m-d', strtotime($date . ' - 1 week'));

        $response[0] = $this->salesStatisticsService->getDailySummary($weekAgoDate);
        $response[1] = $this->salesStatisticsService->getDailySummary($date);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

}