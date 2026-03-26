<?php
namespace App\User\Repositories;

use App\User\Models\Material\PackOptionModel;
use App\User\Models\OrderableItemModel;
use App\User\Models\PriceListItemModel;
use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\MaterialModel;

class MaterialRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }
    
    public function getById($id){
        $response = $this->apiClient->get("/materials/{$id}");

        return $response['data'] ? new MaterialModel($response['data']) : null;
    }

    public function getAll($included = []) {

        $response = $this->apiClient->get("/materials");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialModel($object);
            }
        }

        return $objects;
    }


    public function getByShop($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/materials");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialModel($object);
            }
        }

        return $objects;
    }



    public function getMaterialsToOrderBySupplier($idSupplier, $idShop, $date) {
        $response = $this->apiClient->get("/shops/$idShop/suppliers/$idSupplier/orderable-items?delivery_date=$date");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new OrderableItemModel($object);
            }
        }

        return $objects;
    }

    public function getPackOptionsForAll()
    {
        $response = $this->apiClient->get("/materials/pack-options");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new PackOptionModel($object);
            }
        }

        return $objects;
    }
}