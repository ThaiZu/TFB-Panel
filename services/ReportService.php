<?php
namespace App\User\Services;

use App\User\Repositories\ReportRepository;
use App\User\Repositories\ScheduleRepository;


class ReportService {
    private $reportRepository;


    public function __construct(ReportRepository $reportRepository) {
        $this->reportRepository = $reportRepository;
    }



    public function displaySalesDailyReport($date)
    {
        $response = $this->reportRepository->getSalesDailyReportPDF($date, \GlobalRegistry::get('user')->getIdShop());

        if(!$response['success']) {
            return $response;
        }

        $this->handleReportPDF($response);
        return true;
    }

    public function getSalesDailyReportDocument($date)
    {
        return $this->reportRepository->getSalesDailyReportPDF($date, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSalesDailyReportDocumentNew($date)
    {
        return $this->reportRepository->getSalesDailyReportPDFNew($date, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSalesDailyReportDocumentCSV($date)
    {
        return $this->reportRepository->getSalesDailyReportDocumentCSV($date, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getDailyCashFlowCSV($date)
    {
        return $this->reportRepository->getDailyCashFlowCSV($date, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getRangeCashFlowCSV($dateFrom, $dateTo)
    {
        if($dateFrom > $dateTo){
            $dateFrom = $dateTo;
        }
        if($dateFrom == "") $dateFrom = date('Y-m-d');
        if($dateTo == "") $dateTo = date('Y-m-d');

        return $this->reportRepository->getRangeCashFlowCSV($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getRangeCashFlowCSVSplitted($dateFrom, $dateTo)
    {
        if($dateFrom > $dateTo){
            $dateFrom = $dateTo;
        }
        if($dateFrom == "") $dateFrom = date('Y-m-d');
        if($dateTo == "") $dateTo = date('Y-m-d');

        return $this->reportRepository->getRangeCashFlowCSVSplitted($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSaleMonthlyReportDocument($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);
        return $this->reportRepository->getSalesMonthYearReportPDF($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSaleMonthlyReportDocumentNew($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);
        return $this->reportRepository->getSalesMonthYearReportPDFNew($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());
    }
    public function getMonthlyPaymentBreakdown(string $yearMonth): array
    {
        return $this->reportRepository->getMonthlyPaymentBreakdown($yearMonth, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSaleMonthlyReportDocumentCSV($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);
        return $this->reportRepository->getSalesMonthYearReportCSV($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());
    }

    public function getOriginalPeriodLaterCorrections($dateFrom, $dateTo): array
    {
        return $this->reportRepository->getOriginalPeriodLaterCorrections($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getProductionPlanningProductsPdfDocument($dateFrom, $dateTo, array $weekDays = [])
    {
        if ($dateFrom > $dateTo) {
            $temp = $dateFrom;
            $dateFrom = $dateTo;
            $dateTo = $temp;
        }

        if ($dateFrom == "") {
            $dateFrom = date('Y-m-d', strtotime('-6 days'));
        }

        if ($dateTo == "") {
            $dateTo = date('Y-m-d');
        }

        return $this->reportRepository->getProductionPlanningProductsPdf($dateFrom, $dateTo, $weekDays, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSalesMarginReportDocument($dateFrom, $dateTo)
    {
        return $this->reportRepository->getSalesMargeReportPDF($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());
    }

    public function getSalesMarginReportCsv($dateFrom, $dateTo)
    {
        return $this->reportRepository->getSalesMargeReportCSV($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());
    }

    public function displaySalesMargeReport($dateFrom, $dateTo)
    {
        $response = $this->reportRepository->getSalesMargeReportPDF($dateFrom, $dateTo, \GlobalRegistry::get('user')->getIdShop());

        if(!$response['success']) {
            return $response;
        }

        $this->handleReportPDF($response);
        return true;
    }

    public function displaySalesMonthYearReport($yearMonth)
    {
        $yearMonth = explode("-", $yearMonth);

        $response = $this->reportRepository->getSalesMonthYearReportPDF($yearMonth[0], $yearMonth[1], \GlobalRegistry::get('user')->getIdShop());

        $this->handleReportPDF($response);
    }

    public function handleReportPDF($response)
    {
        $filename = htmlspecialchars($response['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($response['data']));

        echo $response['data'];
    }
}
