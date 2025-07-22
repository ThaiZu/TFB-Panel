<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;
use App\User\Services\ReportService;

class Report extends Controller
{

    private ReportService $reportService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->reportService = $serviceFactory->createReportService();
    }

    public function index()
    {
    }

    public function sales($action = null, $id = null)
    {
        $data['action'] = $action;



        if($action == "generate"){

        }
        else if($action == "daily"){
            if(isset($_GET['date'])){

                $response = $this->reportService->displaySalesDailyReport($_GET['date']);

                if(!$response['success']){
                    $this->warnings = ['warn' => $response['description']];
                }
            }
        }
        else if($action == "monthly"){
//            if(isset($id)){
//                $this->zDocService->displayZDocMonthYear($_GET['date']);
//            }
        }
        else if($action == "marge"){
            if(isset($_GET['date_from']) && isset($_GET['date_to'])){

                $response = $this->reportService->displaySalesMargeReport($_GET['date_from'], $_GET['date_to']);

                if(!$response['success']){
                    $this->warnings = ['warn' => $response['description']];
                }
            }
        }else {

        }

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("report/sales", $data);
    }

}