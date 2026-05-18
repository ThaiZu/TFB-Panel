<?php
namespace App\User\Controllers\B2B;

use App\User\Controllers\Controller;
use App\User\Services\B2B\B2BClientService;
use GlobalRegistry;
use Symfony\Component\HttpFoundation\Request;

/**
 * Kontroler modułu zarządzania klientami B2B.
 *
 * Widoki:
 *   GET /b2b/clients                               → index()      lista klientów B2B sklepu
 *
 * AJAX:
 *   GET  /ajax/b2b/clients                         → list()       filtrowana lista (JSON)
 *   GET  /ajax/b2b/clients/{clientId}/profile      → getProfile() profil per-sklep (JSON)
 *   POST /ajax/b2b/clients/{clientId}/profile      → saveProfile() upsert profilu (JSON)
 *
 * Izolacja danych per-sklep jest zapewniona przez odczyt shopId z sesji zalogowanego użytkownika.
 * Sklep X nie może odczytać ani zmodyfikować danych profilu klienta należących do sklepu Y.
 */
class ClientController extends Controller
{
    public function __construct(private B2BClientService $b2bClientService) {}

    /**
     * Widok listy klientów B2B — strona HTML (szkielet, dane ładowane przez AJAX).
     */
    public function index(): void
    {
        $this->view('b2b/clients/index', []);
    }

    /**
     * AJAX: filtrowana lista klientów B2B dla sklepu zalogowanego użytkownika.
     */
    public function list(): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }

        $filters = array_filter([
            'score'        => $_GET['score'] ?? null,
            'service_mode' => $_GET['service_mode'] ?? null,
            'client_type'  => $_GET['client_type'] ?? null,
            'search'       => $_GET['search'] ?? null,
            'limit'        => isset($_GET['limit']) ? (int)$_GET['limit'] : null,
            'offset'       => isset($_GET['offset']) ? (int)$_GET['offset'] : null,
        ], fn($v) => $v !== null && $v !== '');

        $clients = $this->safeFetch(
            [$this->b2bClientService, 'getClients'],
            $this->warnings,
            [$shopId, $filters],
            []
        );

        $this->json([
            'success' => true,
            'data'    => $clients,  // już surowe tablice z API (z orders_12m, ca_12m, recurrence, credit, profile)
        ])->send();
    }

    /**
     * AJAX: pobierz profil klienta B2B w kontekście sklepu zalogowanego użytkownika.
     */
    public function getProfile(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }

        $profile = $this->safeFetch(
            [$this->b2bClientService, 'getProfile'],
            $this->warnings,
            [$shopId, $clientId],
            null
        );

        if ($profile === null) {
            $this->json(['success' => false, 'message' => 'Brak profilu dla tego klienta.'], 404)->send();
            return;
        }

        $this->json(['success' => true, 'data' => $profile->jsonSerialize()])->send();
    }

    /**
     * AJAX: zapisz (upsert) profil klienta B2B dla sklepu zalogowanego użytkownika.
     * Sklep może edytować wyłącznie własny profil — shopId pochodzi z sesji, nie z żądania.
     */
    public function saveProfile(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }

        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            $this->json(['success' => false, 'message' => 'Brak danych w żądaniu.'], 422)->send();
            return;
        }

        $resp = $this->b2bClientService->saveProfile($shopId, $clientId, $data);
        $this->json($resp, $resp['code'] ?? 200)->send();
    }

    /**
     * AJAX: historia zamówień klienta w kontekście sklepu.
     * Dane obliczane live przez api — brak cache po stronie panelu.
     */
    public function getOrders(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }

        $data = $this->safeFetch(
            [$this->b2bClientService, 'getOrderHistory'],
            $this->warnings,
            [$shopId, $clientId],
            null
        );


        $this->json(['success' => true, 'data' => $data ?? []])->send();
    }

    /**
     * AJAX PATCH: częściowa aktualizacja danych podstawowych klienta B2B.
     * Przyjmuje: company_name, tax_number, street, street_number, city, zip, email, phone.
     */
    public function updateBasicData(int $clientId): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }

        $request = \Symfony\Component\HttpFoundation\Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            $this->json(['success' => false, 'message' => 'Brak danych w żądaniu.'], 422)->send();
            return;
        }

        $resp = $this->b2bClientService->updateBasicData($shopId, $clientId, $data);
        $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500))->send();
    }

    /**
     * Zwraca shopId zalogowanego użytkownika z GlobalRegistry.
     */
    private function getShopId(): ?int
    {
        $user = GlobalRegistry::get('user');
        return $user ? (int)$user->getIdShop() : null;
    }

    /**
     * AJAX POST: pobiera dane klienta WYŁĄCZNIE z VIES.
     * Używane do weryfikacji / odświeżenia danych istniejącego klienta.
     * Body JSON: { "vat_number": "PL1234567890" }
     */
    public function viesFetch(): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }
        $request   = \Symfony\Component\HttpFoundation\Request::createFromGlobals();
        $data      = $this->getJson($request);
        $vatNumber = trim($data['vat_number'] ?? '');
        if (empty($vatNumber)) {
            $this->json(['success' => false, 'message' => 'Podaj numer VAT.'], 422)->send();
            return;
        }
        $resp = $this->b2bClientService->viesFetch($shopId, $vatNumber);
        $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 404))->send();
    }

    /**
     * AJAX POST: weryfikuje numer VAT w VIES.
     * Body JSON: { "vat_number": "PL1234567890" }
     */
    public function vatLookup(): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }
        $request   = \Symfony\Component\HttpFoundation\Request::createFromGlobals();
        $data      = $this->getJson($request);
        $vatNumber = trim($data['vat_number'] ?? '');
        if (empty($vatNumber)) {
            $this->json(['success' => false, 'message' => 'Podaj numer VAT.'], 422)->send();
            return;
        }
        if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,12}$/', $vatNumber)) {
            $this->json(['success' => false, 'message' => 'Niepoprawny format numeru VAT (np. PL1234567890).'], 422)->send();
            return;
        }
        $resp = $this->b2bClientService->vatLookup($shopId, $vatNumber);
        $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 404))->send();
    }
    /**
     * AJAX POST: tworzy nowego klienta B2B na podstawie numeru VAT.
     * Body JSON: { "vat_number": "PL1234567890" }
     */
    public function createFromVat(): void
    {
        $shopId = $this->getShopId();
        if (!$shopId) {
            $this->json(['success' => false, 'message' => 'Brak identyfikatora sklepu.'], 403)->send();
            return;
        }
        $request   = \Symfony\Component\HttpFoundation\Request::createFromGlobals();
        $data      = $this->getJson($request);
        $vatNumber = trim($data['vat_number'] ?? '');
        if (empty($vatNumber)) {
            $this->json(['success' => false, 'message' => 'Podaj numer VAT.'], 422)->send();
            return;
        }
        if (!preg_match('/^[A-Z]{2}[0-9A-Z]{6,12}$/', $vatNumber)) {
            $this->json(['success' => false, 'message' => 'Niepoprawny format numeru VAT (np. PL1234567890).'], 422)->send();
            return;
        }
        $resp = $this->b2bClientService->createFromVat($shopId, $vatNumber);
        $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500))->send();
    }
}
