<?php
namespace App\User\Repositories;


use App\User\Core\ApiClient;
use App\User\Models\ShopMaterialSupplierDeliveryTermsModel;
use App\User\Models\MaterialSupplierModel;

class MaterialSupplierRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data){
        return $this->apiClient->post("/material-suppliers", $data);
    }

    public function lookupVies(string $vatNumber): array
    {
        return $this->apiClient->post('/vies/lookup', ['vat_number' => $vatNumber]);
    }

    public function createOpenForShop(int $idShop, array $data): array
    {
        return $this->apiClient->post("/shops/{$idShop}/manual-open-suppliers", $data);
    }

    public function delete($id){
        return $this->apiClient->delete("/material-suppliers/$id");
    }

    public function patch($id, $data){
        return $this->apiClient->patch("/material-suppliers/$id", $data);
    }

    public function getById($id){
        $response = $this->apiClient->get("/material-suppliers/$id");
        return $response['data'] ? new MaterialSupplierModel($response['data']) : null;
    }

    public function getAll($idShop){
        $response = $this->apiClient->get("/shops/$idShop/material-suppliers");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialSupplierModel($object);
            }
        }

        return $objects;
    }

    public function getByMaterial($idShop, $idMaterial){
        $response = $this->apiClient->get("/shops/$idShop/material-suppliers/materials/$idMaterial");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialSupplierModel($object);
            }
        }

        return $objects;
    }

    public function getDeliveryTerms($idShop, $idSupplier){
        $response = $this->apiClient->get("/shops/{$idShop}/material-suppliers/{$idSupplier}/delivery-terms");
        return $response['data'] ? new ShopMaterialSupplierDeliveryTermsModel($response['data']) : null;
    }

    public function getByShop($idShop){
        $response = $this->apiClient->get("/shops/$idShop/suppliers");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialSupplierModel($object);
            }
        }

        return $objects;
    }

    public function getMaterialsSuppliedBySupplier($idSupplier) {
        $response = $this->apiClient->get("/material-suppliers/$idSupplier/materials");
        $objects = [];

        if (isset($response['data'])) {
            foreach ($response['data'] as $obj) {
                $objects[] = new MaterialSupplierModel($obj);
            }
        }

        return $objects;
    }

    public function assignPack($idSupplier, $idMaterial, $data){
        return $this->apiClient->patch("/shops//$id", $data);
    }


}
