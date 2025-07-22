<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;

class Analysis extends Controller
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

        $data['action'] = $action;

        if($action == "effectiveness"){


        } else {

        }


        $this->view("analysis/sales", $data);
    }

    public function getEffectivnessAnalyse()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->salesStatisticsService->getMontlhySummary($data);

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