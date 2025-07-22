<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\WeekDayModel;

class WeekDayRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAll(){
        $response = $this->apiClient->get("/week-days");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new WeekDayModel($object);
            }
        }

        return $objects;
    }
}