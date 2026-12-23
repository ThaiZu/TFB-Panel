<?php

namespace App\User\Controllers\B2C;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Services\B2C\B2CClientService;
use App\User\Services\ClientService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ClientController extends Controller
{
    public function __construct(
        private B2CClientService $clients,
        private ClientService $clientService
    )
    {
    }

    public function redirectLegacyIndex(): void
    {
        header('Location: ' . ROOT . '/clients/b2c', true, 302);
    }

    public function redirectLegacyCreate(): void
    {
        $status = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302;
        header('Location: ' . ROOT . '/clients/b2c/new', true, $status);
    }

    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('clients', 'pdb_clients', 'b2c')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->view('client/b2c', [
            'action' => null,
            'clients' => $this->clientService->getB2CClients(),
        ]);
    }

    public function create(): void
    {
        $this->view('client/b2c-create', ['csrf' => FranchiseCsrf::token()]);
    }

    public function store(): Response
    {
        if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return $this->json(['success' => false, 'description' => 'Invalid form token'], 403);
        }

        $input = $this->getJson(Request::createFromGlobals());
        $user = GlobalRegistry::get('user');
        $shopId = is_object($user) ? (int) $user->getIdShop() : 0;
        $response = $this->clients->create($shopId, $input);
        $status = (int) ($response['code'] ?? (($response['success'] ?? false) ? 201 : 502));

        return $this->json($response, $status);
    }
}
