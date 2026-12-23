<?php

namespace App\User\Controllers\Sale;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Sale\SalesAnomalyService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class SalesAnomalyController extends Controller
{
    public function __construct(private SalesAnomalyService $salesAnomalyService)
    {
    }

    #[Route('GET', '/sales-anomalies')]
    public function index()
    {
        if ($screen = ShopDashboardScreen::data('till', 'pdb_till', 'controle')) { $this->view('shop-dashboard/index', $screen); return; }
        $request = Request::createFromGlobals();
        $filters = $this->salesAnomalyService->normalizeFilters($request->query->all());
        $result = $this->salesAnomalyService->getAlerts($filters);

        $data = [
            'filters' => $filters,
            'statuses' => $this->salesAnomalyService->getAvailableStatuses(),
            'matchTypes' => $this->salesAnomalyService->getAvailableMatchTypes(),
            'alerts' => $result['alerts'] ?? [],
            'scanDefaults' => $this->salesAnomalyService->getDefaultScanValues($filters),
        ];

        if (!($result['success'] ?? false)) {
            $this->warnings[] = $result['description'] ?? panelMessage('sales_anomalies_load_failed');
        }

        $this->view('sale/sales_anomalies', $data);
    }

    #[Route('GET', '/ajax/sales-anomalies/report.pdf')]
    public function downloadReportPdf(): Response
    {
        $request = Request::createFromGlobals();
        $filters = $this->salesAnomalyService->normalizeFilters($request->query->all());
        $resp = $this->salesAnomalyService->downloadReportPdf($filters);

        if (!($resp['success'] ?? false)) {
            return $this->json($resp, $resp['code'] ?? 500);
        }

        $pdfData = $resp['data'] ?? '';
        $filename = htmlspecialchars($resp['filename'] ?: 'sales_anomalies_report.pdf');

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

    #[Route('GET', '/sales-anomalies/{id:\d+}')]
    public function details(int $id)
    {
        $result = $this->salesAnomalyService->getAlert($id);
        $data = [
            'statuses' => $this->salesAnomalyService->getAvailableStatuses(),
            'alert' => $result['alert'] ?? null,
            'comparisonRows' => [],
            'transactionOneProducts' => [],
            'transactionTwoProducts' => [],
            'scoreBreakdown' => [],
            'skippedScoringComponents' => [],
        ];

        if (($result['success'] ?? false) && !empty($result['alert'])) {
            $data['comparisonRows'] = $this->salesAnomalyService->buildComparisonRows($result['alert']);
            $data['transactionOneProducts'] = $this->salesAnomalyService->extractTransactionProducts($data['comparisonRows'], 'transaction_1_quantity');
            $data['transactionTwoProducts'] = $this->salesAnomalyService->extractTransactionProducts($data['comparisonRows'], 'transaction_2_quantity');
            $data['scoreBreakdown'] = $this->salesAnomalyService->extractScoreBreakdown($result['alert']);
            $data['skippedScoringComponents'] = $this->salesAnomalyService->extractSkippedScoringComponents($result['alert']);
        } else {
            $this->errors[] = $result['description'] ?? panelMessage('sales_anomaly_not_found');
        }

        $this->view('sale/sales_anomaly_details', $data);
    }

    #[Route('POST', '/ajax/sales-anomalies/detect')]
    public function detect()
    {
        $request = Request::createFromGlobals();
        $result = $this->salesAnomalyService->detect($this->getJson($request));

        return $this->json($result, $result['code'] ?? 200);
    }

    #[Route('PATCH', '/ajax/sales-anomalies/{id:\d+}/status')]
    public function updateStatus(int $id)
    {
        $request = Request::createFromGlobals();
        $payload = $this->getJson($request);
        $result = $this->salesAnomalyService->updateStatus($id, (string)($payload['status'] ?? ''));

        return $this->json($result, $result['code'] ?? 200);
    }
}
