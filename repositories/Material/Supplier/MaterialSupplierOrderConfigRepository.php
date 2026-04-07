<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;

class MaterialSupplierOrderConfigRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {}

    /**
     * Pobiera konfigurację zamówieniową dostawcy (minimum + tiery dostawy).
     */
    public function getOrderConfig(int $idSupplier): array
    {
        $response = $this->apiClient->get("/material-suppliers/{$idSupplier}/order-config");
        return $response['data'] ?? [
            'min_order_value' => 0.00,
            'currency_code'   => 'EUR',
            'order_days' => [],
            'tiers'           => [],
        ];
    }
}

