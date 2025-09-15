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

    public function editStocktaking($idStocktaking, $data)
    {
        return $this->apiClient->patch("/stocktakings/$idStocktaking", $data);
    }

    public function getPDFData($id)
    {
        return $this->apiClient->get("/materials/stocktakings/$id/document", false);
    }

    public function revertLastStocktaking($idShop)
    {
        return $this->apiClient->post("/shops/$idShop/materials/stocktakings/revert-last", []);
    }

    public function getAll($idShop)
    {
        $response = $this->apiClient->get("/shops/$idShop/materials/stocktakings");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = StocktakingModel::fromArray($object);
            }
        }

        return $objects;
    }


    public function getById($idShop)
    {
        $response = $this->apiClient->get("/stocktakings/{$idShop}?include=items,summary");
        return StocktakingModel::fromArray($response['data']);
    }

}