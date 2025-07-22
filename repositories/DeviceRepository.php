<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\DeviceModel;

class DeviceRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getDevicesByShop($id_shop)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/devices");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $device){
                $objects[] = new DeviceModel($device);
            }
        }

        return $objects;
    }

}