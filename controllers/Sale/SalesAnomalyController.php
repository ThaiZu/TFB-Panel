<?php

namespace App\User\Controllers\Sale;

use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Sale\SalesAnomalyService;
use Symfony\Component\HttpFoundation\Request;

class SalesAnomalyController extends Controller
{
    public function __construct(private SalesAnomalyService $salesAnomalyService)
    {
    }

    #[Route('GET', '/sales-anomalies')]
    public function index()
    {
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
            $this->warnings[] = $result['description'] ?? 'Nie udało się pobrać alertów.';
        }

        $this->view('sale/sales_anomalies', $data);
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
            $this->errors[] = $result['description'] ?? 'Alert nie został znaleziony.';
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
