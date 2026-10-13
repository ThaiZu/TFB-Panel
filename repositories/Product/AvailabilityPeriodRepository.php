<?php
namespace App\User\Repositories\Product;

use App\User\Core\ApiClient;
use App\User\Models\Product\AvailabilityPeriodModel;

class AvailabilityPeriodRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getById($id, $includeProducts)
    {
        $include = $includeProducts ? "?include=products" : "";
        $res = $this->apiClient->get("/product-availability-periods/{$id}{$include}");
        return AvailabilityPeriodModel::fromArray($response['data']) ?? null;
    }

    public function getAll()
    {
        $response = $this->apiClient->get("/product-availability-periods");
        $objects = [];
        if (isset($response['data'])) {
            foreach ($response['data'] as $data) {
                $objects[] = AvailabilityPeriodModel::fromArray($data);
            }
        }
        return $objects;
    }

    public function generateDocumentForProductsByPeriodForShop($idShop, $id)
    {
        return $this->apiClient->get("/shops/$idShop/product-availability-periods/{$id}/products/document", false);
    }

    public function generateBulkDocumentForProductsByPeriodForShop($idShop, $data){
        return $this->apiClient->postToGetMultiplePDF("/shops/$idShop/product-availability-periods/products/document", $data);
    }
}
