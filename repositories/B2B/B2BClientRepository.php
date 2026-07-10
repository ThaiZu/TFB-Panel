<?php
namespace App\User\Repositories\B2B;

use App\User\Core\ApiClient;
use App\User\Models\Client\ClientShopProfileModel;

/**
 * Repozytorium dla klientów B2B.
 *
 * Obsługuje dwa zasoby API:
 * - lista klientów B2B sklepu (dane globalne z api)
 * - profil per-sklep klienta (client_shop_profiles)
 *
 * Izolacja danych per sklep jest gwarantowana przez ścieżkę /panel/shops/{shopId}/...
 */
class B2BClientRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Zwraca listę klientów B2B dla danego sklepu z opcjonalnymi filtrami.
     * Zwraca surowe tablice z API — zawierają pełne dane agregatowe,
     * profil per-sklep, recurrence i credit info.
     *
     * @param int   $shopId
     * @param array $filters  Obsługiwane klucze: score, service_mode, client_type, search, limit, offset
     * @return array[]
     */
    public function getList(int $shopId, array $filters = []): array
    {
        $params = array_filter([
            'type'         => 'b2b',
            'with_profile' => 1,
            'score'        => $filters['score'] ?? null,
            'service_mode' => $filters['service_mode'] ?? null,
            'client_type'  => $filters['client_type'] ?? null,
            'search'       => $filters['search'] ?? null,
            'limit'        => $filters['limit'] ?? null,
            'offset'       => $filters['offset'] ?? null,
        ], fn($v) => $v !== null && $v !== '');

        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/b2b/clients",
            $params
        );

        if (!($response['success'] ?? false) || empty($response['data'])) {
            return [];
        }

        // Zwracamy surowe tablice — api dostarcza pełne dane agregatowe
        return $response['data'];
    }
    /**
     * Zwraca listę klientów B2B dla danego sklepu z opcjonalnymi filtrami.
     * Zwraca surowe tablice z API — zawierają pełne dane agregatowe,
     * profil per-sklep, recurrence i credit info.
     *
     * @param int   $shopId
     * @param array $filters  Obsługiwane klucze: score, service_mode, client_type, search, limit, offset
     * @return array[]
     */
    public function getById(int $shopId, int $id, array $filters = []): array
    {
        $params = array_filter([
            'type'         => 'b2b',
            'with_profile' => 1,
            'score'        => $filters['score'] ?? null,
            'service_mode' => $filters['service_mode'] ?? null,
            'client_type'  => $filters['client_type'] ?? null,
            'search'       => $filters['search'] ?? null,
            'limit'        => $filters['limit'] ?? null,
            'offset'       => $filters['offset'] ?? null,
        ], fn($v) => $v !== null && $v !== '');

        $response = $this->apiClient->where(
            "/panel/shops/$shopId/b2b/clients/$id",
            $params
        );

        if (!($response['success'] ?? false) || empty($response['data'])) {
            return [];
        }

        // Zwracamy surowe tablice — api dostarcza pełne dane agregatowe
        return $response['data'];
    }

    /**
     * Zwraca profil klienta B2B w kontekście konkretnego sklepu.
     * Zawiera dane per-sklep: typ, tryb obsługi, limit kredytowy, cache scoringowy.
     */
    public function getProfile(int $shopId, int $clientId): ?ClientShopProfileModel
    {
        $response = $this->apiClient->get(
            "/panel/shops/{$shopId}/b2b/clients/{$clientId}/profile"
        );

        if (!($response['success'] ?? false) || empty($response['data'])) {
            return null;
        }

        return new ClientShopProfileModel($response['data']);
    }

    /**
     * Tworzy lub aktualizuje profil klienta B2B w kontekście konkretnego sklepu (upsert).
     *
     * @param int   $shopId
     * @param int   $clientId
     * @param array $data  Dane do zapisania (score, client_type, service_mode, credit_enabled, credit_limit)
     */
    public function upsertProfile(int $shopId, int $clientId, array $data): array
    {
        return $this->apiClient->post(
            "/panel/shops/{$shopId}/b2b/clients/{$clientId}/profile",
            $data
        );
    }

    /**
    /**
     * Zwraca historię zamówień klienta w kontekście danego sklepu (live z api).
     * Zwraca: orders_12m, ca_12m, avg_ticket, last_order_at, recurrence, recent[].
     */
    public function getOrderHistory(int $shopId, int $clientId, int $limit = 20): ?array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/b2b/clients/{$clientId}/orders",
            ['limit' => $limit]
        );

        if (!($response['success'] ?? false)) {
            return null;
        }
        return $response['data'] ?? null;
    }

    /**
     * Pobiera dane klienta WYŁĄCZNIE z VIES (bez sprawdzania lokalnej bazy).
     * Używane do weryfikacji / odświeżenia danych istniejącego klienta.
     */
    public function viesFetch(int $shopId, string $vatNumber): array
    {
        return $this->apiClient->post(
            "/panel/shops/{$shopId}/b2b/clients/vies-fetch",
            ['vat_number' => $vatNumber]
        );
    }

    /**
     * Weryfikuje numer VAT w VIES przez API.
     * Zwraca dane firmy lub informację o istniejącym kliencie.
     */
    public function vatLookup(int $shopId, string $vatNumber): array
    {
        return $this->apiClient->post(
            "/panel/shops/{$shopId}/b2b/clients/vat-lookup",
            ['vat_number' => $vatNumber]
        );
    }
    /**
     * Tworzy nowego klienta B2B na podstawie numeru VAT.
     * Jeśli klient już istnieje — zwraca jego dane z flagą already_added.
     */
    public function createFromVat(int $shopId, string $vatNumber): array
    {
        return $this->apiClient->post(
            "/panel/shops/{$shopId}/b2b/clients",
            ['vat_number' => $vatNumber]
        );
    }

    /**
     * Częściowa aktualizacja danych podstawowych klienta B2B.
     */
    public function updateBasicData(int $shopId, int $clientId, array $data): array
    {
        return $this->apiClient->patch(
            "/panel/shops/{$shopId}/b2b/clients/{$clientId}",
            $data
        );
    }
}
