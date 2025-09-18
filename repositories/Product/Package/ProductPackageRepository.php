<?php
namespace App\User\Repositories\Product\Package;

use App\User\Core\ApiClient;
use App\User\Models\Product\ProductPackageModel;
use App\User\Models\ProductPackageCalculationModel;

class ProductPackageRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAll()
    {
        $response = $this->apiClient->get("/packages");
        $objects = [];

        if (isset($response['data'])) {
            foreach ($response['data'] as $object) {
                $objects[] = new ProductPackageModel($object);
            }
        }

        return $objects;
    }

    public function getById($id){
        $response = $this->apiClient->get("/packages/{$id}");

        return $response['data'] ? new ProductPackageModel($response['data']) : null;
    }

    public function getCalculation($idShop, $id)
    {
        $response = $this->apiClient->get("/shops/$idShop/packages/{$id}/cost");

        return $response['data'] ? new ProductPackageCalculationModel($response['data']) : null;
    }

}