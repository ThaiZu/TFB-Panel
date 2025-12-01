<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\ScheduleModel;
use App\User\Models\Shop\ShopModel;

class ShopRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getWorkstations(){
        $response = $this->apiClient->get("/shops/workstations");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new EmployeeWorkstationModel($object);
            }
        }

        return $objects;
    }

    public function getById($id, $include = [])
    {
        $queryStr = $include ? "?include=" . implode(",", $include) : "";
        $response = $this->apiClient->get("/shops/{$id}{$queryStr}");

        return $response['data'] ? ShopModel::fromArray($response['data']) : null;
    }
}