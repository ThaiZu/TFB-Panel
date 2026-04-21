<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class ShopInsightRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera dane benchmarku dla sklepu z API.
     * Zwraca null jeśli dane niewystarczające (< 3 sklepów).
     */
    public function getInsight(int $shopId, int $year, int $month): ?array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/insights",
            ['year' => $year, 'month' => $month]
        );

        if (!($response['success'] ?? false)) {
            return null;
        }

        return $response['data'] ?? null;
    }
}

