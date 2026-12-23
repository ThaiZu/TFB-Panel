<?php

namespace App\User\Controllers\Sale;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class SalesCorrectionController extends Controller
{
    private \App\User\Services\Sale\SalesCorrectionService $salesCorrectionService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->salesCorrectionService = $serviceFactory->createSalesCorrectionService();
    }

    #[Route('GET', '/sales-corrections')]
    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('till', 'pdb_till', 'corrections')) { $this->view('shop-dashboard/index', $screen); return; }
        // TEMP: sales_corrections.view check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.view')) {
        //     http_response_code(403);
        //     $this->view('403', []);
        //     return;
        // }

        $request = Request::createFromGlobals();
        $filters = $this->salesCorrectionService->normalizeFilters($request->query->all());
        $result = $this->salesCorrectionService->getList($filters);

        if (!($result['success'] ?? false)) {
            $this->warnings[] = $result['description'] ?? panelMessage('sales_corrections_load_failed');
        }

        $this->view('sale/sales_corrections/index', [
            'filters' => $filters,
            'corrections' => $result['items'] ?? [],
            'pagination' => $result['pagination'] ?? [],
            'statuses' => $this->salesCorrectionService->getStatuses(),
            'refundPaymentTypes' => $this->salesCorrectionService->getRefundPaymentTypes(),
        ]);
    }

    #[Route('GET', '/transactions/{id:\d+}/corrections/new')]
    public function createForm(int $id): void
    {
        // TEMP: sales_corrections.create check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.create')) {
        //     http_response_code(403);
        //     $this->view('403', []);
        //     return;
        // }

        $result = $this->salesCorrectionService->getTransactionState($id);
        if (!($result['success'] ?? false)) {
            $this->errors[] = $result['description'] ?? panelMessage('sales_correction_state_failed');
        }

        $this->view('sale/sales_corrections/create', [
            'state' => $result['state'] ?? null,
            'transactionId' => $id,
            'dispositions' => $this->salesCorrectionService->getDispositions(),
            'refundPaymentTypes' => $this->salesCorrectionService->getRefundPaymentTypes(),
        ]);
    }

    #[Route('GET', '/sales-corrections/{id:\d+}')]
    public function details(int $id): void
    {
        // TEMP: sales_corrections.view check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.view')) {
        //     http_response_code(403);
        //     $this->view('403', []);
        //     return;
        // }

        $result = $this->salesCorrectionService->getDetails($id);
        if (!($result['success'] ?? false)) {
            $this->errors[] = $result['description'] ?? panelMessage('sales_correction_not_found');
        }

        $this->view('sale/sales_corrections/details', [
            'correction' => $result['correction'] ?? null,
        ]);
    }

    #[Route('GET', '/ajax/transactions/{id:\d+}/correction-state')]
    public function transactionState(int $id)
    {
        // TEMP: sales_corrections.create check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.view') && !$this->hasPermission('sales_corrections.create')) {
        //     return $this->json(['success' => false, 'description' => 'FORBIDDEN'], 403);
        // }

        $result = $this->salesCorrectionService->getTransactionState($id);
        $state = $result['state'] ? $result['state']->all() : null;

        return $this->json([
            'success' => $result['success'] ?? false,
            'data' => $state,
            'description' => $result['description'] ?? null,
        ], $result['code'] ?? 200);
    }

    #[Route('POST', '/ajax/transactions/{id:\d+}/corrections')]
    public function create(int $id)
    {
        // TEMP: sales_corrections.create check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.create')) {
        //     return $this->json(['success' => false, 'description' => 'FORBIDDEN'], 403);
        // }

        $request = Request::createFromGlobals();
        $result = $this->salesCorrectionService->create($id, $this->getJson($request));

        return $this->json($result, $result['code'] ?? 200);
    }

    #[Route('POST', '/ajax/sales-corrections/{id:\d+}/cancel')]
    public function cancel(int $id)
    {
        // TEMP: sales_corrections.cancel check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.cancel')) {
        //     return $this->json(['success' => false, 'description' => 'FORBIDDEN'], 403);
        // }

        $request = Request::createFromGlobals();
        $payload = $this->getJson($request);
        $result = $this->salesCorrectionService->cancel($id, (string)($payload['reason'] ?? ''));

        return $this->json($result, $result['code'] ?? 200);
    }

    #[Route('GET', '/ajax/sales-corrections/{id:\d+}/document')]
    public function document(int $id): Response
    {
        // TEMP: sales_corrections.download check disabled for testing.
        // if (!$this->hasPermission('sales_corrections.download')) {
        //     return $this->json(['success' => false, 'message' => 'FORBIDDEN'], 403);
        // }

        $resp = $this->salesCorrectionService->getDocument($id);

        if (!($resp['success'] ?? false)) {
            return new Response(
                json_encode(['success' => false, 'message' => $resp['description'] ?? 'Error']),
                $resp['code'] ?? 500,
                ['Content-Type' => 'application/json']
            );
        }

        $pdfData = $resp['data'];
        $filename = htmlspecialchars($resp['filename'] ?: "sales-correction-{$id}.pdf");

        return new Response($pdfData, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Content-Length' => strlen($pdfData),
        ]);
    }
}
