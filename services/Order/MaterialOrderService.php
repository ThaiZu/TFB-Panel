<?php
namespace App\User\Services;

use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\MaterialOrderRepository;
use App\User\Repositories\MaterialRepository;


class MaterialOrderService {
    private $materialOrderRepository;

    public function __construct(
        MaterialOrderRepository $materialOrderRepository
    ) {
        $this->materialOrderRepository = $materialOrderRepository;
    }

    public function insert($idSupplier, $data, $sendToProduction = false){
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        $idShop = \GlobalRegistry::get('user')->getIdShop();

        return $this->materialOrderRepository->insert($idShop, $idSupplier, $data);
    }

    public function createManualOpenDelivery(array $data): array
    {
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->materialOrderRepository->createManualOpenDelivery(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    /**
     * Przetwarza dane z wizarda nowego zamówienia i wysyła do API.
     * Obsługuje tryb jedno-dostawny (delivery_mode=1) i split (delivery_mode=2).
     */
    public function insertFromWizard(int $idSupplier, array $data): array
    {
        $idEmployee = \GlobalRegistry::get('user')->getId();
        $idShop     = \GlobalRegistry::get('user')->getIdShop();
        $delivMode  = (int) ($data['delivery_mode'] ?? 1);
        $items      = $data['items'] ?? [];

        if (empty($items)) {
            return ['ok' => false, 'code' => 400, 'message' => 'Brak produktów w zamówieniu.'];
        }

        if ($delivMode === 2) {
            // Split: dwa zamówienia ze wspólnym batch key
            $batchKey = 'BATCH-' . $idShop . '-' . strtoupper(bin2hex(random_bytes(8)));

            $items1 = $this->buildOrderItems($items, 1);
            $items2 = $this->buildOrderItems($items, 2);

            if (empty($items1) || empty($items2)) {
                return ['ok' => false, 'code' => 400, 'message' => 'Nieprawidłowy podział dostawy — jeden z odcinków jest pusty.'];
            }

            $payload1 = [
                'id_employee'     => $idEmployee,
                'expected_date'   => $data['delivery_date'],
                'order_batch_key' => $batchKey,
                'batch_index'     => 1,
                'items'           => $items1,
            ];
            $resp1 = $this->materialOrderRepository->insertDirect($idShop, $idSupplier, $payload1);
            if (!($resp1['success'] ?? false)) {
                return [
                    'ok'      => false,
                    'code'    => $resp1['code'] ?? 500,
                    'message' => $resp1['description'] ?? 'Błąd tworzenia zamówienia (dostawa 1).',
                ];
            }

            $payload2 = [
                'id_employee'     => $idEmployee,
                'expected_date'   => $data['delivery_date2'],
                'order_batch_key' => $batchKey,
                'batch_index'     => 2,
                'items'           => $items2,
            ];
            $resp2 = $this->materialOrderRepository->insertDirect($idShop, $idSupplier, $payload2);
            if (!($resp2['success'] ?? false)) {
                return [
                    'ok'      => false,
                    'code'    => $resp2['code'] ?? 500,
                    'message' => $resp2['description'] ?? 'Błąd tworzenia zamówienia (dostawa 2).',
                ];
            }

            return ['ok' => true, 'code' => 201, 'success' => true];

        } else {
            // Jedno zamówienie
            $items1 = $this->buildOrderItems($items, 1);

            if (empty($items1)) {
                return ['ok' => false, 'code' => 400, 'message' => 'Brak produktów do zamówienia.'];
            }

            $payload = [
                'id_employee'   => $idEmployee,
                'expected_date' => $data['delivery_date'],
                'items'         => $items1,
            ];

            $resp = $this->materialOrderRepository->insertDirect($idShop, $idSupplier, $payload);
            if (!($resp['success'] ?? false)) {
                return [
                    'ok'      => false,
                    'code'    => $resp['code'] ?? 500,
                    'message' => $resp['description'] ?? 'Błąd tworzenia zamówienia.',
                ];
            }

            return ['ok' => true, 'code' => 201, 'success' => true];
        }
    }

    /**
     * Przekształca pozycje z formatu wizarda na format API (paczki).
     * Wizard wysyła qty w sztukach (kartony * pack_size), stąd przeliczenie ceil(qty / pack_size).
     */
    private function buildOrderItems(array $items, int $delivIndex): array
    {
        $result = [];

        foreach ($items as $item) {
            $qty = $delivIndex === 1
                ? (float) ($item['qty_delivery_1'] ?? 0)
                : (float) ($item['qty_delivery_2'] ?? 0);

            if ($qty <= 0) {
                continue;
            }

            $packSize    = (float) ($item['pack_size_in_base_unit'] ?? 1);
            if ($packSize <= 0) {
                $packSize = 1;
            }
            $packQty      = (int) ceil($qty / $packSize);
            $packPriceNet = round((float) ($item['pack_price_net'] ?? 0), 4);

            $result[] = [
                'id_material'            => (int) $item['id_material'],
                'supplier_sku'           => $item['supplier_sku'] ?? null,
                'material_name'          => $item['material_name'] ?? null,
                'pack_quantity'          => $packQty,
                'pack_size_in_base_unit' => $packSize,
                'id_unit'                => (int) ($item['id_unit'] ?? 5),
                'pack_price_net'         => $packPriceNet,
            ];
        }

        return $result;
    }

    public function getDeliveredOrderSummary($idOrder)
    {
        return $this->materialOrderRepository->getDeliveredOrderSummary($idOrder);
    }

    public function saveDelivery($idOrder, $data){
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->materialOrderRepository->saveDelivery($idOrder, $data);
    }

    public function patch($idOrder, $data){
        return $this->materialOrderRepository->patch($idOrder, $data);
    }

    public function sendEmail($idOrder, $data){
        return $this->materialOrderRepository->sendEmail($idOrder, $data);
    }

    public function getPDFData($idOrder)
    {
        return $this->materialOrderRepository->getPDFData($idOrder);
    }

    public function getByStatus(array $status, ?int $idMaterial = null)
    {
        $orders = $this->materialOrderRepository->getByStatus(
            \GlobalRegistry::get('user')->getIdShop(),
            $status,
            $idMaterial
        );

        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_pending_orders"));
        }
        return $orders;
    }

    public function getOrderedMaterials()
    {
        return $this->materialOrderRepository->getOrderedMaterials(
            \GlobalRegistry::get('user')->getIdShop()
        );
    }

    public function getWithProducts($idOrder)
    {
        $orders = $this->materialOrderRepository->getById($idOrder, true);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_elements"));
        }
        return $orders;
    }
    public function getWithProductsAndInTransit($idOrder)
    {
        $orders = $this->materialOrderRepository->getById($idOrder, true, true);
        if (empty($orders)) {
            throw new DataNotFoundException(getMessageDirectTranslation("order", "no_elements"));
        }
        return $orders;
    }

//    public function sendToProduction($idOrder, $data)
//    {
//        return $this->materialOrderRepository->sendToProduction($idOrder, $data);
//    }

    public function sortProductsByName($products)
    {
        usort($products, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });
        return $products;
    }

    public function handleReportPDF($response)
    {
        $filename = htmlspecialchars($response['filename']);

        header('Cache-Control: public');
        header('Content-type: application/pdf');
        header("Content-Disposition: attachment; filename={$filename}");
        header('Content-Length: '.strlen($response['data']));

        echo $response['data'];
    }

    public function splitBySupplierType($orders)
    {
        $data = [
            'integrated' => [],
            'standard' => []
        ];

        if(count($orders) > 0){
            foreach ($orders as $order) {
                if($order->integratedSupplier()) {
                    $data['integrated'][] = $order;
                } else {
                    $data['standard'][] = $order;
                }
            }
        }

        return $data;
    }

    public function getOrderProformaPresignedURL($idOrder)
    {
        return $this->materialOrderRepository->getOrderProformaPresignedURL($idOrder);
    }

    public function getSupplementOrders(): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->materialOrderRepository->getSupplementOrders($idShop);
    }

    public function getSupplementPDFData(int $idOrder): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->materialOrderRepository->getSupplementPDFData($idOrder, $idShop);
    }

    public function archiveSupplementOrder(int $idOrder): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->materialOrderRepository->archiveSupplementOrder($idOrder, $idShop);
    }

    public function getSupplierFulfillment(int $idOrder): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        $response = $this->materialOrderRepository->getSupplierFulfillment($idShop, $idOrder);

        return $this->unwrapApiData($response);
    }

    public function getSupplierFulfillmentDocuments(int $idOrder): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        $response = $this->materialOrderRepository->getSupplierFulfillmentDocuments($idShop, $idOrder);

        return $this->unwrapApiData($response);
    }

    public function getSupplierFulfillmentDocument(int $idOrder, int $documentId): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->materialOrderRepository->getSupplierFulfillmentDocument($idShop, $idOrder, $documentId);
    }

    public function getSupplierFulfillmentCmrStatus(int $idOrder): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        $response = $this->materialOrderRepository->getSupplierFulfillmentCmrStatus($idShop, $idOrder);

        return $this->unwrapApiData($response);
    }

    private function unwrapApiData(array $response): array
    {
        if (!($response['success'] ?? false)) {
            return [
                'success' => false,
                'ok' => false,
                'code' => $response['code'] ?? 500,
                'description' => $response['description'] ?? null,
                'data' => [],
            ];
        }

        $data = $response['data'] ?? [];
        if (is_array($data) && array_key_exists('data', $data)) {
            $data = $data['data'];
        }

        return [
            'success' => true,
            'ok' => true,
            'code' => $response['code'] ?? 200,
            'data' => $data ?? [],
        ];
    }
}
