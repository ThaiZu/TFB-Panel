<?php

namespace App\User\Repositories;


use App\User\Models\CostModel;

class CostRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAll() {
        $response = $this->apiClient->get("/costs");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new CostModel($obj);
            }
        }

        return $objects;
    }

}