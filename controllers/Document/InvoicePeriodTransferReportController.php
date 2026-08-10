<?php
namespace App\User\Controllers\Document;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Repositories\InvoicePeriodTransferReportRepository;
use App\User\Services\InvoicePeriodTransferReportService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class InvoicePeriodTransferReportController extends Controller
{
    private InvoicePeriodTransferReportService $service;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $repository = new InvoicePeriodTransferReportRepository($serviceFactory->getApiClient());
        $this->service = new InvoicePeriodTransferReportService($repository);
    }

    public function monthlySummary()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year') ?: date('Y-m');
        $response = $this->service->getMonthlySummary($monthYear);

        return $this->json($response['data'] ?? [], $response['code'] ?? 200);
    }

    public function monthlyDocument()
    {
        $request = Request::createFromGlobals();
        $monthYear = $request->query->get('month_year') ?: date('Y-m');
        $direction = $request->query->get('direction') ?: 'out';
        $response = $this->service->getMonthlyDocument($monthYear, $direction);

        if (!($response['success'] ?? false)) {
            $response['message'] = $response['description'] ?? 'REPORT_DOWNLOAD_ERROR';
            return $this->json($response, $response['code'] ?? 500);
        }

        $pdfData = $response['data'];
        $filename = htmlspecialchars($response['filename'] ?? "invoice_period_transfers_{$direction}_{$monthYear}.pdf");

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length' => strlen($pdfData),
            ]
        );
    }
}
