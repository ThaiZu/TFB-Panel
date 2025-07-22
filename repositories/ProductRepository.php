<?php
namespace App\User\Repositories;

use App\User\Models\ProductModel;
use App\User\Core\ApiClient;

class ProductRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAvailableToSale($id_shop) {
        $response = $this->apiClient->get("/shops/$id_shop/products/available");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new ProductModel($object);
            }
        }

        return $objects;
    }

    public function patchProductAvailableToSale($id_shop, $id_product, $data) {
        return $this->apiClient->patch("/shops/{$id_shop}/products/{$id_product}", $data);
    }

    public function getAllergenSummaryDocument()
    {
        return $this->apiClient->get("/products/allergens/document", false);
    }
}