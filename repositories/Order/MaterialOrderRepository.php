<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\Material\DeliveredOrderModel;
use App\User\Models\Material\InTransitOrderModel;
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

    /**
     * Tworzy zamówienie bezpośrednio z wizarda (endpoint bez requisition).
     */
    public function insertDirect($idShop, $idSupplier, $data)
    {
        return $this->apiClient->post("/shops/{$idShop}/suppliers/{$idSupplier}/order", $data);
    }

    public function insertDirectBatch($idShop, $idSupplier, array $orders)
    {
        return $this->apiClient->post("/shops/{$idShop}/suppliers/{$idSupplier}/order", [
            'orders' => $orders,
        ]);
    }

    public function saveDelivery($idOrder, $data)
    {
        return $this->apiClient->post("/orders/{$idOrder}/delivery", $data);
    }

    public function createManualOpenDelivery(int $idShop, array $data)
    {
        return $this->apiClient->post("/shops/{$idShop}/manual-open-deliveries", $data);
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

    public function getByStatus($idShop, array $status, ?int $idMaterial = null)
    {
        $status = implode(",", $status);
        $url = "/shops/{$idShop}/orders?status={$status}";

        if ($idMaterial !== null) {
            $url .= "&id_material={$idMaterial}";
        }

        $response = $this->apiClient->get($url);
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $data){
                $objects[] = new OrderModel($data);
            }
        }
        return $objects;
    }

    public function getOrderedMaterials($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/orders/materials");
        return $response['data'] ?? [];
    }

    public function getById($idOrder, $includeProducts = false, $includeInTransit = false)
    {
        $include = "";

        if($includeProducts)
            $include = "?include=products";

        if($includeInTransit)
            $include .= $include ? ",in_transit" : "?include=in_transit";

        $response = $this->apiClient->get("/orders/{$idOrder}$include");
        if($includeInTransit){
            return $response['data'] ? new InTransitOrderModel($response['data']) : null;
        } else {
            return $response['data'] ? new OrderModel($response['data']) : null;
        }
    }

    public function getDeliveredOrderSummary($idOrder)
    {
        $response = $this->apiClient->get("/deliveries/{$idOrder}?include=products");
        return $response['data'] ? new DeliveredOrderModel($response['data']) : null;
    }



//    public function sendToProduction($idOrder, $data)
//    {
//        return $this->apiClient->post("/material-orders/{$idOrder}/send-to-production", $data);
//    }

    public function getOrderProformaPresignedURL($idOrder)
    {
        return $this->apiClient->get("/material-orders/{$idOrder}/proforma/presigned-url");
    }

    public function getSupplementOrders(int $idShop): array
    {
        $response = $this->apiClient->get("/shops/{$idShop}/supplement-orders");
        return $response['data'] ?? [];
    }

    public function getSupplementPDFData(int $idOrder, int $idShop): array
    {
        return $this->apiClient->get("/supplement-orders/{$idOrder}/document?id_shop={$idShop}", false);
    }

    public function archiveSupplementOrder(int $idOrder, int $idShop): array
    {
        return $this->apiClient->patch("/supplement-orders/{$idOrder}/archive?id_shop={$idShop}", []);
    }

    public function getSupplierFulfillment(int $idShop, int $idOrder): array
    {
        return $this->apiClient->get("/shops/{$idShop}/orders/{$idOrder}/supplier-fulfillment");
    }

    public function getSupplierFulfillmentDocuments(int $idShop, int $idOrder): array
    {
        return $this->apiClient->get("/shops/{$idShop}/orders/{$idOrder}/supplier-fulfillment/documents");
    }

    public function getSupplierFulfillmentDocument(int $idShop, int $idOrder, int $documentId): array
    {
        return $this->apiClient->get(
            "/shops/{$idShop}/orders/{$idOrder}/supplier-fulfillment/documents/{$documentId}",
            false
        );
    }

    public function getSupplierFulfillmentCmrStatus(int $idShop, int $idOrder): array
    {
        return $this->apiClient->get("/shops/{$idShop}/orders/{$idOrder}/supplier-fulfillment/documents/cmr/status");
    }
}
