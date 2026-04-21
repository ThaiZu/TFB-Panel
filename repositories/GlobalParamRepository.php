<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class GlobalParamRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera wartość globalnego parametru z API.
     * Zwraca null jeśli parametr nie istnieje.
     */
    public function getParam(string $key): ?array
    {
        $response = $this->apiClient->get("/admin/global-params/{$key}");
        return (isset($response['data']['key'])) ? $response['data'] : null;
    }
}

