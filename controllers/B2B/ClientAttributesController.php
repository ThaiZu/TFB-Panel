<?php
namespace App\User\Controllers\B2B;

use App\User\Controllers\Controller;
use App\User\Services\B2B\B2BClientAttributesService;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kontroler atrybutów opisowych klientów B2B.
 *
 * AJAX:
 *   GET  /ajax/b2b/dictionaries                   → getDictionaries()
 *   GET  /ajax/b2b/clients/{clientId}/attributes  → getAttributes()
 *   POST /ajax/b2b/clients/{clientId}/attributes  → saveAttributes()
 */
class ClientAttributesController extends Controller
{
    public function __construct(private B2BClientAttributesService $service) {}

    public function getDictionaries(): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => panelMessage('no_shop')], 403)->send();
            return;
        }
        $data = $this->service->getDictionaries($shopId);
        $this->json(['success' => true, 'data' => $data])->send();
    }

    public function getAttributes(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => panelMessage('no_shop')], 403)->send();
            return;
        }
        $data = $this->service->getAttributes($shopId, $clientId);
        $this->json(['success' => true, 'data' => $data])->send();
    }

    public function saveAttributes(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => panelMessage('no_shop')], 403)->send();
            return;
        }
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            $this->json(['success' => false, 'message' => panelMessage('no_data')], 422)->send();
            return;
        }

        $resp = $this->service->saveAttributes($shopId, $clientId, $data);
        $this->json($resp, $resp['code'] ?? 200)->send();
    }

    private function getShopId(): ?int
    {
        $user = GlobalRegistry::get('user');
        return $user ? (int)$user->getIdShop() : null;
    }
}

