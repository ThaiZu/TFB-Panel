<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\StocktakingModel;

class MaterialStocktakingRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function verifyCodes($idShop, $data)
    {
        return $this->apiClient->post("/shops/$idShop/materials/stocktakings/verify-codes", $data);
    }

    public function acceptStocktaking($idShop, $data)
    {
        return $this->apiClient->post("/shops/$idShop/materials/stocktakings", $data);
    }

    public function getPDFData($id)
    {
        return $this->apiClient->get("/materials/stocktakings/$id/document", false);
    }

    public function getAll($idShop)
    {
        $response = $this->apiClient->get("/shops/$idShop/materials/stocktakings");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new StocktakingModel($object);
            }
        }

        return $objects;
    }

}