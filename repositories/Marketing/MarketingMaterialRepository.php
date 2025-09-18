<?php
namespace App\User\Repositories\Marketing;

use App\User\Core\ApiClient;
use App\User\Models\Marketing\MarketingMaterialModel;
use App\User\Models\Marketing\MarketingMaterialTypeModel;

class MarketingMaterialRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getByShop($idShop)
    {
        $response = $this->apiClient->get("/shops/$idShop/marketing-materials");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MarketingMaterialModel($object);
            }
        }

        return $objects;
    }

    public function getById(int $id)
    {
        $response = $this->apiClient->get("/marketing-materials/{$id}");
        return MarketingMaterialModel::fromArray($response['data']) ?? null;
    }

    public function getTypes()
    {
        $response = $this->apiClient->get("/marketing-material-types");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new MarketingMaterialTypeModel($object);
            }
        }

        return $objects;
    }

}