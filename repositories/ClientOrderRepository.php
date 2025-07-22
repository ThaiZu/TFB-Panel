<?php

namespace App\User\Repositories;

use App\User\Models\ClientOrderRejectionReasonModel;
use App\User\Models\ClientModel;
use App\User\Models\ClientOrderModel;

class ClientOrderRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data) {
        return $this->apiClient->post("/client", $data);
    }

    public function patch($id_order, $data) {
        return $this->apiClient->patch("/client-order/$id_order", $data);
    }

    public function delete($id_client) {
        return $this->apiClient->delete("/client/{$id_client}");
    }

    public function getUnpickedOrders($id_shop) {
        $response = $this->apiClient->get("/franchise/{$id_shop}/client-order/unpicked");

        $orders = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $orderData){
                $orders[] = new ClientOrderModel($orderData);
            }
        }

        return $orders;
    }

    public function getByPickUpDate($id_shop, $pick_up_date) {
        $response = $this->apiClient->get("/franchisee-shop/{$id_shop}/client-order/{$pick_up_date}");

        $orders = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $orderData){
                $orders[] = new ClientOrderModel($orderData);
            }
        }

        return $orders;
    }

    public function getClientsWithOrder($id_shop) {
        $response = $this->apiClient->get("/franchise/{$id_shop}/client-order/clients");

        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $clients[] = new ClientModel($clientData);
            }
        }

        return $clients;
    }


    public function getOrderRejectionReasons() {
        $response = $this->apiClient->get("/client-order/rejection-reasons");
        $rejection_reasons = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $rejection_reasons[] = new ClientOrderRejectionReasonModel($clientData);
            }
        }

        return $rejection_reasons;
    }

    public function getById($id_order) {
        $response = $this->apiClient->get("/client-order/{$id_order}");

        return $response['data'] ? new ClientOrderModel($response['data']) : null;
    }

}