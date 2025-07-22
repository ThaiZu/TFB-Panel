<?php

namespace App\User\Repositories;

class MaterialPriceRepository
{

    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function recalcAvgPrice($idShop)
    {
        return $this->apiClient->patch("/shops/$idShop/materials/avg-price", []);
    }
}