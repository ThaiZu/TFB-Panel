<?php

namespace App\User\Repositories;

use App\User\Models\ClientModel;
use App\User\Models\ViesApiClientModel;

class ClientRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data) {
        return $this->apiClient->post("/clients", $data);
    }

    public function patch($data) {
        return $this->apiClient->patch("/clients/{$data['id']}", $data);
    }

    public function delete($id_client) {
        return $this->apiClient->delete("/clients/{$id_client}");
    }

    public function getById($id_client) {
        $response = $this->apiClient->get("/clients/{$id_client}");

        return $response['data'] ? new ClientModel($response['data']) : null;
    }

    public function getB2B($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/clients?type=b2b");
        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $clients[] = new ClientModel($clientData);
            }
        }

        return $clients;
    }

    public function getB2C($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/clients?type=b2c");
        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $clients[] = new ClientModel($clientData);
            }
        }

        return $clients;
    }

    public function getClientByVatId($tax_number) {
        $response = $this->apiClient->get("/clients?vat_id={$tax_number}&vies_check=true");

        return $response['data'] ? new ClientModel($response['data'][0]) : null;
    }
}