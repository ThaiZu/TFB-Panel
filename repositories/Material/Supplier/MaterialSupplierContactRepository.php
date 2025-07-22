<?php
namespace App\User\Repositories;


use App\User\Core\ApiClient;
use App\User\Models\MaterialSupplierContactModel;
use App\User\Models\ShopMaterialSupplierDeliveryTermsModel;
use App\User\Models\MaterialSupplierModel;

class MaterialSupplierContactRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($idShop, $idSupplier, $data){
        return $this->apiClient->post("/shops/$idShop/material-suppliers/$idSupplier/contacts", $data);
    }

    public function delete($id){
        return $this->apiClient->delete("/material-supplier-contacts/$id");
    }

    public function patch($id, $data){
        return $this->apiClient->patch("/material-supplier-contacts/$id", $data);
    }

    public function getById($id){
        $response = $this->apiClient->get("/material-supplier-contacts/$id");
        return $response['data'] ? new MaterialSupplierContactModel($response['data']) : null;
    }

    public function getByShopAndSupplier($idShop, $idSupplier){
        $response = $this->apiClient->get("/shops/$idShop/material-suppliers/$idSupplier/contacts");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialSupplierContactModel($object);
            }
        }

        return $objects;
    }

}