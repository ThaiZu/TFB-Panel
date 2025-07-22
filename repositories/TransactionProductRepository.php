<?php

namespace App\User\Repositories;


class TransactionProductRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }


    public function updateProductDiscount($data) {

        return $this->apiClient->patch("/transaction/{$data['id_transaction']}/product/{$data['id_product']}/discount", $data);
    }

    public function patch($idTransaction, $data)
    {
        return $this->apiClient->patch("/transactions/$idTransaction/products", $data);
    }
}