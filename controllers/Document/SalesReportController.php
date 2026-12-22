<?php

namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Report\DailySalesExportService;
use App\User\Services\Report\DailySalesWorkbook;
use App\User\Services\ReportService;
use App\User\Services\SalesStatisticsService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class SalesReportController extends Controller
{
    private ReportService $reportService;
    private SalesStatisticsService $salesStatisticsService;
    private DailySalesExportService $dailySalesExportService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->reportService = $serviceFactory->createReportService();
        $this->salesStatisticsService = $serviceFactory->createSalesStatisticsService();
        $this->dailySalesExportService = $serviceFactory->createDailySalesExportService();
    }

    public function legacyMargin()
    {
        $query = Request::createFromGlobals()->query->all();
        return new \Symfony\Component\HttpFoundation\RedirectResponse(
            ROOT . '/reports/sales/margin' . ($query ? '?' . http_build_query($query) : '')
        );
    }

    public function margin()
    {
        $query = Request::createFromGlobals()->query;
        $from = $query->get('date_from', date('Y-m-d'));
        $to = $query->get('date_to', date('Y-m-d'));
        $errorKey = null;
        if ($query->has('date_from') || $query->has('date_to')) {
            $validDate = static function ($value): bool {
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                return $date && $date->format('Y-m-d') === $value;
            };
            if (!$query->has('date_from') || !$query->has('date_to') || !$validDate($from) || !$validDate($to)) {
                $errorKey = 'select_date';
            } elseif ($from > $to) {
                $errorKey = 'date_from_must_be_less_than_date_to';
            } else {
                $result = $this->reportService->getSalesMarginReportDocument($from, $to);
                if (!empty($result['success'])) {
                    $response = new Response($result['data']);
                    $response->headers->set('Content-Type', 'application/pdf');
                    $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
                        'attachment', basename($result['filename'] ?? 'sales-margin.pdf'), 'sales-margin.pdf'
                    ));
                    return $response;
                }
                $errorKey = 'correction_report_load_error';
            }
        }
        $this->view('report/sale/margin', ['dateFrom' => $from, 'dateTo' => $to, 'reportErrorKey' => $errorKey]);
    }

    public function marginCsv()
    {
        $query = Request::createFromGlobals()->query;
        $from = $query->get('date_from', date('Y-m-d'));
        $to = $query->get('date_to', date('Y-m-d'));
        $validDate = static function ($value): bool {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value;
        };

        if (!$query->has('date_from') || !$query->has('date_to') || !$validDate($from) || !$validDate($to) || $from > $to) {
            return $this->view('report/sale/margin', ['dateFrom' => $from, 'dateTo' => $to, 'reportErrorKey' => $from > $to ? 'date_from_must_be_less_than_date_to' : 'select_date']);
        }

        $result = $this->reportService->getSalesMarginReportCsv($from, $to);
        if (empty($result['success'])) {
            return $this->view('report/sale/margin', ['dateFrom' => $from, 'dateTo' => $to, 'reportErrorKey' => 'correction_report_load_error']);
        }

        $data = $result['data'];
        $filename = htmlspecialchars($result['filename'] ?? 'sales-margin.csv');
        return new Response($data, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=' . $filename,
            'Content-Length' => strlen($data),
        ]);
    }

    public function daily()
    {

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $data['exportDateMin'] = DailySalesExportService::shiftDay(date('Y-m-d'), -DailySalesExportService::MAX_AGE_DAYS);
        $data['exportDateMax'] = DailySalesExportService::shiftDay(date('Y-m-d'), -1);
        $this->view("report/sale/daily", $data);
    }

    /** All sales of a past day: the Excel workbook (eight sheets) or the CSV of the sold lines. */
    public function getDailySalesExport(): Response
    {
        $query = Request::createFromGlobals()->query;
        $language = strtolower(substr((string)\GlobalRegistry::get('lang_code'), 0, 2));
        $labels = loadTranslations('page', $language, 'report');
        $day = DailySalesExportService::validDay((string)$query->get('date', ''), date('Y-m-d'));
        $format = $query->get('format', 'xlsx');
        if ($day === null || !in_array($format, ['xlsx', 'csv'], true)) {
            return $this->dailySalesExportError($labels['dse_invalid_day'], 422);
        }

        // One read per ticket: do not keep the other pages of this session waiting.
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        @set_time_limit(180);
        try {
            $sales = $this->dailySalesExportService->read((int)\GlobalRegistry::get('user')->getIdShop(), $day, $labels);
        } catch (\RuntimeException $e) {
            error_log('Daily sales export: read failed (HTTP ' . (int)$e->getCode() . ')');
            return $this->dailySalesExportError($labels['dse_read_error'], in_array($e->getCode(), [401, 403], true) ? $e->getCode() : 502);
        }
        if ($sales === null) {
            return $this->dailySalesExportError($labels['dse_no_sales'], 404);
        }

        $shop = (string)(\GlobalRegistry::get('panel_shop_context')['shop_name'] ?? '');
        $workbook = new DailySalesWorkbook($labels, APP_CURRENCY_SYMBOL, $language);
        $csv = $format === 'csv';
        return new Response($csv ? $workbook->csv($sales) : $workbook->xlsx($sales, $shop), 200, [
            'Content-Type' => $csv ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $workbook->filename($shop, $day, $format) . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function dailySalesExportError(string $message, int $status): Response
    {
        $response = $this->json(['message' => $message], $status);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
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
