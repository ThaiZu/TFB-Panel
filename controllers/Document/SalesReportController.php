<?php

namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\ReportService;
use App\User\Services\SalesStatisticsService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SalesReportController extends Controller
{
    private ReportService $reportService;
    private SalesStatisticsService $salesStatisticsService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->reportService = $serviceFactory->createReportService();
        $this->salesStatisticsService = $serviceFactory->createSalesStatisticsService();
    }

    public function daily()
    {

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("report/sale/daily", $data);
    }

    public function range()
    {
        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("report/sale/range", $data);
    }

    public function monthly()
    {

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("report/sale/monthly", $data);
    }


    public function getDailySummary()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date') ?: date('Y-m-d');

        return $this->json($this->salesStatisticsService->getDailySummary($date));
    }

    public function getMonthlySummary()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year') ?: date('Y-m');
        $result = $this->salesStatisticsService->getMontlhySummary([
            'date_from' => $monthYear,
            'date_to' => $monthYear,
        ]);

        return $this->json($result[0] ?? []);
    }

    public function getMonthlyLaterCorrections()
    {
        // TEMP: sales_corrections.view check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.view')) {
        //     return $this->json(['success' => false, 'description' => 'FORBIDDEN'], 403);
        // }

        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year') ?: date('Y-m');
        $dateFrom = date('Y-m-01', strtotime($monthYear . '-01'));
        $dateTo = date('Y-m-t', strtotime($monthYear . '-01'));
        $response = $this->reportService->getOriginalPeriodLaterCorrections($dateFrom, $dateTo);

        return $this->json($response['data'] ?? [], $response['code'] ?? 200);
    }

    public function getDailyReport()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');


        $resp = $this->reportService->getSalesDailyReportDocument($date);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            $resp['message'] = $resp['description'] ?? 'REPORT_DOWNLOAD_ERROR';
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function getDailyReportNew()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');


        $resp = $this->reportService->getSalesDailyReportDocumentNew($date);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            $resp['message'] = $resp['description'] ?? 'REPORT_DOWNLOAD_ERROR';
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function getDailyReportCSV()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');

        $resp = $this->reportService->getSalesDailyReportDocumentCSV($date);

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


    public function getMonthlyReport()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year');

        if(is_null($monthYear)){
            return $this->json([], 404);
        }
        $resp = $this->reportService->getSaleMonthlyReportDocument($monthYear);

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function getMonthlyReportNew()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year');

        if(is_null($monthYear)){
            return $this->json([], 404);
        }
        $resp = $this->reportService->getSaleMonthlyReportDocumentNew($monthYear);

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function getMonthlyReportCSV()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year');

        if(is_null($monthYear)){
            return $this->json([], 404);
        }
        $resp = $this->reportService->getSaleMonthlyReportDocumentCSV($monthYear);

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

    public function getDailyCashFlowCSV()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');

        $resp = $this->reportService->getDailyCashFlowCSV($date);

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

    public function getCashFlowInDateRangeCSV()
    {
        $request = Request::createFromGlobals();
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');

        $resp = $this->reportService->getRangeCashFlowCSV($dateFrom, $dateTo);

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

    public function getCashFlowInDateRangeCSVSplitted()
    {
        $request = Request::createFromGlobals();
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');

        $resp = $this->reportService->getRangeCashFlowCSVSplitted($dateFrom, $dateTo);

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