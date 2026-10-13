<?php

namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\ClientOrderRejectionReasonModel;
use App\User\Models\ClientModel;

class ClientOrderRepository
{
    private $apiClient;

    /**
     * @param ApiClient $apiClient
     */
    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data) {
        return $this->apiClient->post("/client-orders", $data);
    }

    public function patch($idOrder, $data) {
        return $this->apiClient->patch("/client-orders/$idOrder", $data);
    }

    public function patchProduct($idOrder, $idProduct, $data) {
        return $this->apiClient->patch("/client-orders/$idOrder/products/$idProduct", $data);
    }

    public function deleteProduct($idOrder, $idProduct) {
        return $this->apiClient->delete("/client-orders/$idOrder/products/$idProduct");
    }

    public function addProduct($idOrder, $data) {
        return $this->apiClient->post("/client-orders/$idOrder/products", $data);
    }

    public function delete($id_client) {
        return $this->apiClient->delete("/client-orders/{$id_client}");
    }

    public function getUnpickedOrders($idShop) {
        return $this->getByShop($idShop, ['status' => 'UNPICKED']);
    }

    public function getByShop($idShop, $includeProducts = false, $optionalParams = []) {

        if($includeProducts){
            $optionalParams['include'] = "products";
        }

        if(!empty($optionalParams)) {
            $queryString = http_build_query($optionalParams);
        }

        $response = $this->apiClient->get("/shops/{$idShop}/client-orders?$queryString");

        $orders = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $orderData){
                $orders[] = \App\User\Models\Client\OrderModel::fromArray($orderData);
            }
        }

        return $orders;
    }

    public function getClientsWithOrder($idShop) {
        $response = $this->apiClient->get("/shops/{$idShop}/client-orders/clients");

        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $clients[] = new ClientModel($clientData);
            }
        }

        return $clients;
    }


    public function getOrderRejectionReasons() {
        $response = $this->apiClient->get("/client-orders/rejection-reasons");
        $rejection_reasons = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $clientData){
                $rejection_reasons[] = new ClientOrderRejectionReasonModel($clientData);
            }
        }

        return $rejection_reasons;
    }

    public function getEditorOrder(int $id): array
    {
        $response = $this->apiClient->get("/client-orders/{$id}?include=products");
        if (!($response['success'] ?? false) || !is_array($response['data'] ?? null)) {
            throw new \RuntimeException('Order unavailable', 502);
        }
        return $response['data'];
    }

    public function getById($idOrder) {
        $response = $this->apiClient->get("/client-orders/{$idOrder}?include=products");

        return $response['data'] ? \App\User\Models\Client\OrderModel::fromArray($response['data']) : null;
    }

}
