<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\Material\OrderModel;
use App\User\Models\MaterialModel;

class MaterialOrderRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($idShop, $idSupplier, $data)
    {
        return $this->apiClient->post("/shops/{$idShop}/suppliers/{$idSupplier}/order", $data);
    }

    public function saveDelivery($idOrder, $data)
    {
        return $this->apiClient->post("/orders/{$idOrder}/delivery", $data);
    }

    public function patch($idOrder, $data)
    {
        return $this->apiClient->patch("/orders/{$idOrder}", $data);
    }

    public function sendEmail($idOrder, $data)
    {
        return $this->apiClient->post("/orders/{$idOrder}/email", $data);
    }

    public function getPDFData($idOrder)
    {
        return $this->apiClient->get("/orders/{$idOrder}/document", false);
    }

    public function getByStatus($idShop, $status)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/orders?status={$status}");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $data){
                $objects[] = new OrderModel($data);
            }
        }
        return $objects;

    }

    public function getById($idOrder, $includeProducts = false)
    {
        $include = "";

        if($includeProducts)
            $include = "?include=products";

        $response = $this->apiClient->get("/orders/{$idOrder}$include");
        return $response['data'] ? new OrderModel($response['data']) : null;
    }

    public function sendToProduction($idOrder, $data)
    {
        return $this->apiClient->post("/material-orders/{$idOrder}/send-to-production", $data);
    }

    public function getOrderProformaPresignedURL($idOrder)
    {
        return $this->apiClient->get("/material-orders/{$idOrder}/proforma/presigned-url");
    }
}