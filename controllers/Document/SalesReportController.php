<?php

namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\ReportService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SalesReportController extends Controller
{
    private ReportService $reportService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->reportService = $serviceFactory->createReportService();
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

    public function getDailyReport()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');


        $resp = $this->reportService->getSalesDailyReportDocument($date);

        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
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