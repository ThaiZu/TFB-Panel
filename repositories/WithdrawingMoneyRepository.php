<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\ScheduleModel;
use App\User\Models\WithdrawingMoneyModel;

class WithdrawingMoneyRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function where($id_device, $params){
        $response = $this->apiClient->where("/device/{$id_device}/withdrawing-money", $params);
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new WithdrawingMoneyModel($object);
            }
        }

        return $objects;
    }
}