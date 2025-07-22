<?php
namespace App\User\Repositories;

use App\User\Models\OrderableItemModel;
use App\User\Models\PriceListItemModel;
use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\MaterialModel;
use App\User\Models\RecipeModel;

class RecipeRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function recalculateAll($idShop){
        return $this->apiClient->post("/shops/$idShop/recipes/recalculate", []);
    }



    public function getWithPrice($idShop) {
        $response = $this->apiClient->get("/shops/$idShop/recipes");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new RecipeModel($object);
            }
        }

        return $objects;
    }

    public function getAll() {
        $response = $this->apiClient->get("/recipes");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new RecipeModel($object);
            }
        }

        return $objects;
    }

}