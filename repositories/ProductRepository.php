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

    public function updateSalesPrice($id_shop, $id_product, $data) {
        return $this->apiClient->patch("/shops/{$id_shop}/products/{$id_product}/price", $data);
    }

    public function updateInventory($id_shop, $id_product, $data) {
        return $this->apiClient->patch("/shops/{$id_shop}/products/{$id_product}/inventory", $data);
    }

    public function getAllergenSummaryDocument()
    {
        return $this->apiClient->get("/products/allergens/document", false);
    }

    public function getProductCardDocument($id)
    {
        return $this->apiClient->get("/products/$id/technical-sheet", false);
    }

    public function getPriceList($idShop, $data)
    {
        return $this->apiClient->get("/shops/{$idShop}/products/price-list/document?category_ids=" . implode(",", $data['category_ids']), false);
    }

    public function getById($idShop, $id)
    {
        $response = $this->apiClient->get("/shops/$idShop/products/{$id}");
        return $response['data'] ? new ProductModel($response['data']) : null;
    }
}