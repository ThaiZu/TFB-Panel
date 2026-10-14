<?php

namespace App\User\Repositories\B2C;

use App\User\Core\ApiClient;

final class B2CClientRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function create(int $shopId, array $data): array
    {
        return $this->apiClient->post('/shops/' . $shopId . '/clients', $data);
    }
}
