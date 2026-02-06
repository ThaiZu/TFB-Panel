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
}