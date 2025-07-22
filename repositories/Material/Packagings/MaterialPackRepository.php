<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\MaterialPackModel;
use App\User\Models\ShopMaterialPackModel;

class MaterialPackRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getBySupplierAndMaterial($idSupplier, $idMaterial)
    {
        $response = $this->apiClient->get("/material-suppliers/$idSupplier/materials/$idMaterial/packagings");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialPackModel($object);
            }
        }

        return $objects;
    }

    public function getPacksPossibleToSaleInShopByMaterial($idShop, $idMaterial)
    {
        $response = $this->apiClient->get("/shops/$idShop/materials/$idMaterial/packs");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = ShopMaterialPackModel::fromApiData(
                    $object
                );
            }
        }

        return $objects;
    }

    public function getByShopAndSupplierAndMaterialWithPrice($idShop, $idSupplier, $idMaterial)
    {
        $response = $this->apiClient->get("/shops/$idShop/material-suppliers/$idSupplier/materials/$idMaterial/packagings?include=price");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MaterialPackModel($object);
            }
        }

        return $objects;
    }

    public function updatePrice($idPackaging, $data)
    {
        return $this->apiClient->patch("/material-packagings/$idPackaging/price", $data);
    }

    public function insert($idShop, $data)
    {
        return $this->apiClient->post("/shops/$idShop/material-packs", $data);
    }

    public function updatePackSupplier($idShop, $idSupplier, $idPack, $data)
    {
        return $this->apiClient->patch("/shops/$idShop/material-suppliers/$idSupplier/packs/$idPack", $data);
    }


}