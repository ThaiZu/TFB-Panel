<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class ShopMetricTargetRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera targety dla sklepu i miesiąca z API.
     * Zwraca tablicę indeksowaną metric_key.
     */
    public function getTargets(int $shopId, int $year, int $month): array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/targets",
            ['year' => $year, 'month' => $month]
        );
        return ($response['success'] && isset($response['data'])) ? $response['data'] : [];
    }

    /**
     * Pobiera targety dla całego roku z API (brak parametru month).
     * Zwraca tablicę: { 1: {metrics...}, ..., 12: {...} }
     */
    public function getYearlyTargets(int $shopId, int $year): array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/targets",
            ['year' => $year]
        );
        return ($response['success'] && isset($response['data'])) ? $response['data'] : [];
    }

    /**
     * Pobiera ewaluację target vs realizacja z API.
     * Zwraca tablicę indeksowaną metric_key.
     */
    public function getEvaluation(int $shopId, int $year, int $month): array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/targets/evaluation",
            ['year' => $year, 'month' => $month]
        );
        return ($response['success'] && isset($response['data'])) ? $response['data'] : [];
    }

    /**
     * Pobiera miesięczne dane B2B (YoY) z API.
     * Zwraca tablicę z kluczami: current_year, prev_year, months[], summary{}.
     */
    public function getB2BYearly(int $shopId, int $year): array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/b2b/yearly",
            ['year' => $year]
        );
        return ($response['success'] && isset($response['data'])) ? $response['data'] : [];
    }
}
