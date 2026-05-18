<?php
namespace App\User\Repositories\B2B;

use App\User\Core\ApiClient;

/**
 * Repozytorium atrybutów opisowych klientów B2B.
 *
 * Proxy do API endpointów:
 *   GET  /panel/shops/{shopId}/b2b/dictionaries
 *   GET  /panel/shops/{shopId}/b2b/clients/{clientId}/attributes
 *   POST /panel/shops/{shopId}/b2b/clients/{clientId}/attributes
 */
class B2BClientAttributesRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Zwraca słowniki (types, sectors, interests, departments) per brand.
     */
    public function getDictionaries(int $shopId): array
    {
        // ApiClient::get() pakuje body w $response['data'] (json_decode(body, true))
        // ResponseHandler::send($data) wysyła dane bezpośrednio (bez wrappera success/data)
        // więc $response['data'] = ['types' => [...], 'sectors' => [...], ...]
        $response = $this->apiClient->get("/panel/shops/{$shopId}/b2b/dictionaries");
        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    /**
     * Zwraca bieżące przypisania atrybutów klienta per sklep.
     */
    public function getAttributes(int $shopId, int $clientId): array
    {
        $response = $this->apiClient->get("/panel/shops/{$shopId}/b2b/clients/{$clientId}/attributes");
        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    /**
     * Zapisuje przypisania atrybutów klienta per sklep.
     */
    public function saveAttributes(int $shopId, int $clientId, array $data): array
    {
        return $this->apiClient->post(
            "/panel/shops/{$shopId}/b2b/clients/{$clientId}/attributes",
            $data
        );
    }
}

