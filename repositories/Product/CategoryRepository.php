<?php
namespace App\User\Repositories\Product;

use App\User\Core\ApiClient;
use App\User\Models\Product\CategoryModel;

class CategoryRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getById($id){
        $response = $this->apiClient->get("/product-categories/{$id}");

        return $response['data'] ? new CategoryModel($response['data']) : null;
    }

    public function getAll()
    {
        $response = $this->apiClient->get("/product-categories");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $element){
                $objects[] = new CategoryModel($element);
            }
        }

        return $objects;
    }

    public function getUsed()
    {
        $response = $this->apiClient->get("/product-categories/used");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $element){
                $objects[] = new CategoryModel($element);
            }
        }

        return $objects;
    }


}