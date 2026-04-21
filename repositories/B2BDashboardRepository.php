<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class B2BDashboardRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function getDashboard(int $shopId, int $year, int $month): ?array
    {
        $response = $this->apiClient->where(
            "/panel/shops/{$shopId}/b2b/dashboard",
            ['year' => $year, 'month' => $month]
        );

        if (!($response['success'] ?? false)) {
            return null;
        }

        return $response['data'] ?? null;
    }
}

