<?php

namespace App\User\Controllers\Analysis;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductionPlanningController extends Controller
{
    private $productionPlanningService;
    private $weekDayService;
    private $reportService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->productionPlanningService = $serviceFactory->createProductionPlanningService();
        $this->weekDayService = $serviceFactory->createWeekDayService();
        $this->reportService = $serviceFactory->createReportService();
    }

    public function index()
    {
        $dateFrom = $_GET["date_from"] ?? date("Y-m-d", strtotime("-6 days"));
        $dateTo = $_GET["date_to"] ?? date("Y-m-d");
        $selectedWeekDays = $_GET["week_days"] ?? [];
        $useDayparts = isset($_GET["use_dayparts"]);
        $weekDays = $this->weekDayService->getAll();

        if (!is_array($selectedWeekDays)) {
            $selectedWeekDays = [];
        }

        if (!isset($_GET["week_days_initialized"])) {
            $selectedWeekDays = array_map(function ($weekDay) {
                return (int)$weekDay->getId();
            }, $weekDays);
        }

        $data["date_from"] = $dateFrom;
        $data["date_to"] = $dateTo;
        $data["use_dayparts"] = $useDayparts;
        $data["selected_week_days"] = array_map("intval", $selectedWeekDays);
        $data["week_days"] = $weekDays;
        $data["overview"] = $this->productionPlanningService->getOverview($dateFrom, $dateTo, $selectedWeekDays, $useDayparts);

        $this->view("analysis/production_planning", $data);
    }

    public function downloadProductsPdf(): Response
    {
        $dateFrom = $_GET["date_from"] ?? date("Y-m-d", strtotime("-6 days"));
        $dateTo = $_GET["date_to"] ?? date("Y-m-d");
        $selectedWeekDays = $_GET["week_days"] ?? [];
        $weekDays = $this->weekDayService->getAll();

        if (is_string($selectedWeekDays) && $selectedWeekDays !== "") {
            $selectedWeekDays = explode(",", $selectedWeekDays);
        }

        if (!is_array($selectedWeekDays)) {
            $selectedWeekDays = [];
        }

        if (!isset($_GET["week_days_initialized"])) {
            $selectedWeekDays = array_map(function ($weekDay) {
                return (int)$weekDay->getId();
            }, $weekDays);
        }

        $resp = $this->reportService->getProductionPlanningProductsPdfDocument($dateFrom, $dateTo, $selectedWeekDays);

        if (!$resp["success"]) {
            return $this->json($resp, $resp["code"]);
        }

        $pdfData = $resp["data"];
        $filename = htmlspecialchars($resp["filename"]);

        return new Response(
            $pdfData,
            200,
            [
                "Content-Type" => "application/pdf",
                "Content-Disposition" => "attachment; filename={$filename}",
                "Content-Length" => strlen($pdfData),
            ]
        );
    }

    public function getRawPlanogramCSV()
    {
        $request = Request::createFromGlobals();
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');


        $resp = $this->productionPlanningService->getRawPlanogramCSV($dateFrom, $dateTo);

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'text/csv',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }
}
