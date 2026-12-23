<?php

namespace App\User\Controllers\Sale;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboard;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class TransactionController extends Controller
{
    private $transactionService;
    private $clientService;
    private $salesCorrectionService;
    private $apiClient;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->apiClient = $serviceFactory->getApiClient();
        $this->transactionService = $serviceFactory->createTransactionService();
        $this->clientService = $serviceFactory->createClientService();
        $this->salesCorrectionService = $serviceFactory->createSalesCorrectionService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    #[Route('GET', '/transactions')]
    public function manage()
    {
        if ($screen = ShopDashboardScreen::data('till', 'pdb_till', 'tickets')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['b2b_clients'] = $this->clientService->getB2BClients();
        $data['b2c_clients'] = $this->clientService->getB2CClients();

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;

        $this->view("sale/transaction", $data);
    }

    #[Route('GET', '/transactions/{id:\d+}')]
    public function details($id)
    {
        $data['transaction'] = $this->safeFetch([$this->transactionService, 'getById'], $this->errors, [$id, true], null);
        $data['correctionState'] = null;
        $user = \GlobalRegistry::get('user');
        $permissions = $user && method_exists($user, 'getPermissions') ? ($user->getPermissions() ?? []) : [];
        $flatPermissions = [];
        if (is_array($permissions)) {
            foreach ($permissions as $value) {
                if (is_array($value)) {
                    foreach ($value as $permission) {
                        $flatPermissions[] = (string)$permission;
                    }
                } else {
                    $flatPermissions[] = (string)$value;
                }
            }
        }
        // TEMP: sales_corrections.create check disabled for testing.
        // if (in_array('sales_corrections.create', $flatPermissions, true)) {
        $correctionStateResult = $this->salesCorrectionService->getTransactionState((int)$id);
        if ($correctionStateResult['success'] ?? false) {
            $data['correctionState'] = $correctionStateResult['state'];
        }
        // }
        $data['b2b_clients'] = $this->clientService->getB2BClients();
        $data['b2c_clients'] = $this->clientService->getB2CClients();

        if (empty($data['transaction'])) {
            $this->errors[] = panelMessage('transaction_not_found');
        }

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;

        $this->view("sale/transaction_details", $data);
    }

    #[Route('GET', '/ajax/transactions')]
    public function getTransactions()
    {
        $request = Request::createFromGlobals();
        $date = $request->query->get('date');

        if(is_null($date)){
            return $this->json([], 404);
        }

        $resp = $this->transactionService->getByShopAndDate($date);
        return $this->json($resp);
    }


    #[Route('GET', '/ajax/transactions/{id:\d+}')]
    public function getById($id)
    {
        $includeProducts = false;

        $request = Request::createFromGlobals();
        $include = $request->query->get('include') ?? "";
        $splitted = explode(',', $include);

        if(in_array('products', $splitted)){
            $includeProducts = true;
        }

        $resp = $this->transactionService->getById($id, $includeProducts);
        return $this->json($resp);
    }

    #[Route('PATCH', '/ajax/transactions/{id:\d+}')]
    public function updateTransaction($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->transactionService->patch($id, $data);

        return $this->json($resp, $resp['code']);
    }

    /**
     * The receipt of a transaction: the sheet written by the Panel, or TF Buddy's PDF when it cannot be written.
     * Only available when no invoice exists for the transaction (enforced by API).
     */
    #[Route('GET', '/ajax/transactions/{id:\d+}/receipt')]
    public function getReceiptPdf(int $id): Response
    {
        $user = \GlobalRegistry::get('user');
        $shop = $user ? (int)$user->getIdShop() : 0;
        if ($shop > 0) {
            ShopDashboard::open($this->apiClient, $shop, null);
            ShopDashboard::sendReceipt($id, (string)\GlobalRegistry::get('lang_code'));
        }

        $resp = $this->transactionService->getReceiptPdf($id);

        if (!$resp['success']) {
            return new Response(
                json_encode(['success' => false, 'message' => $resp['description'] ?? 'Error']),
                $resp['code'] ?? 500,
                ['Content-Type' => 'application/json']
            );
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename'] ?? 'receipt.pdf');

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
}
