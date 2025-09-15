<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\MaterialInventoryModel;
use App\User\Models\OfferModel;

class MaterialInventoryRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getStockLevels($idShop){
        $response = $this->apiClient->get("/shops/$idShop/material-inventory");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new MaterialInventoryModel($obj);
            }
        }

        return $objects;
    }

    public function patch($id_shop, $id_material, $data){
        return $this->apiClient->patch("/shops/$id_shop/material-inventory/$id_material", $data);
    }

    public function eraseInventory($id_shop, $data){
        return $this->apiClient->patch("/shops/$id_shop/material-inventory/erase", $data);
    }

}