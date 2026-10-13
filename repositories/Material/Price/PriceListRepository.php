<?php
namespace App\User\Repositories\Material\Price;

use App\User\Core\ApiClient;

class PriceListRepository
{
    public function __construct(
        private ApiClient $apiClient
    )
    {}

    public function getPriceListPdf($idShop, $idSupplier)
    {
        return $this->apiClient->get("/shops/{$idShop}/material-suppliers/{$idSupplier}/price-lists/pdf", false);
    }

    public function getPriceListSchedule($idShop, $idSupplier): array
    {
        $response = $this->apiClient->get("/material-suppliers/{$idSupplier}/shops/{$idShop}/price-lists/schedule");
        return $response['data'] ?? [];
    }

    public function getGlobalPriceListSchedule($idSupplier): array
    {
        $response = $this->apiClient->get("/material-suppliers/{$idSupplier}/price-lists/global/schedule?include_history=1");
        return $response['data'] ?? [];
    }

    public function getBatchDetails($batchId): array
    {
        $response = $this->apiClient->get("/price-change-batches/{$batchId}/details");
        return $response['data'] ?? [];
    }

    public function confirmBatchRead($batchId, $idShop, $idEmployee): bool
    {
        $response = $this->apiClient->post("/price-change-batches/{$batchId}/read", [
            'id_shop'     => $idShop,
            'id_employee' => $idEmployee,
        ]);
        return !empty($response['data']['success']) || !empty($response['success']);
    }
}
