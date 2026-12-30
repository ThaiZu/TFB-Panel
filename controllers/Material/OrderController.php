<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Repositories\MaterialSupplierOrderConfigRepository;
use App\User\Routing\Route;
use App\User\Services\EmailService;
use App\User\Services\MaterialOrderService;
use App\User\Services\MaterialRequisitionService;
use App\User\Services\MaterialService;
use App\User\Services\MaterialSupplierService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class OrderController extends Controller
{



    public function __construct(
        private MaterialService $materialService,
        private MaterialSupplierService $supplierService,
        private MaterialOrderService $materialOrderService,
        private MaterialRequisitionService $materialRequisitionService,
        private EmailService $emailService,
        private MaterialSupplierOrderConfigRepository $configRepo
    ) {
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }


    public function pending()
    {
        if ($screen = ShopDashboardScreen::data('supplier-orders', 'pdb_supplier_orders', 'cours')) { $this->view('shop-dashboard/index', $screen); return; }
        $orders = $this->safeFetch([$this->materialOrderService, 'getByStatus'], $this->warnings, [['NEW', 'IN_TRANSIT']]);
        $splittedOrders = $this->materialOrderService->splitBySupplierType($orders);
        $data['ordersFromIntegrated'] = $splittedOrders['integrated'];
        $data['ordersFromStandard'] = $splittedOrders['standard'];

        $data['suppliers'] = $this->supplierService->getAll();
        $data['central_suppliers'] = array_filter($data['suppliers'], fn($s) => $s->isCentral());
        $data['supplementOrders'] = $this->safeFetch([$this->materialOrderService, 'getSupplementOrders'], $this->warnings, []);

        $this->view("order/pending", $data);
    }

    public function manualOpenDelivery()
    {
        $data['materials'] = array_values(array_filter(
            $this->safeFetch([$this->materialService, 'getByShop'], $this->errors, []),
            fn($material) => $material->getSourceType() === 'OPEN'
        ));
        $data['suppliers'] = array_values(array_filter(
            $this->safeFetch([$this->supplierService, 'getAll'], $this->errors, []),
            fn($supplier) => $supplier->getType() === 'OPEN'
        ));
        $data['units'] = (new ServiceFactory())->createUnitService()->getAll();
        $data['errors'] = $this->errors;
        $this->view('order/manual_open_delivery', $data);
    }

    public function saveManualOpenDelivery()
    {
        $data = $this->getJson(Request::createFromGlobals());
        if (empty($data)) return $this->json([], 400);
        $resp = $this->materialOrderService->createManualOpenDelivery($data);
        return $this->json($resp, $resp['code'] ?? 500);
    }

    public function lookupManualOpenSupplierVies()
    {
        $data = $this->getJson(Request::createFromGlobals());
        $resp = $this->supplierService->lookupVies((string) ($data['vat_number'] ?? ''));
        return $this->json($resp, $resp['code'] ?? 500);
    }

    public function createManualOpenSupplier()
    {
        $data = $this->getJson(Request::createFromGlobals());
        $resp = $this->supplierService->createOpenForCurrentShop($data);
        return $this->json($resp, $resp['code'] ?? 500);
    }


    /** The supplier is chosen on the screen; the previous pages start from the list of orders. */
    public function newOrder()
    {
        if ($screen = ShopDashboardScreen::data('supplier-orders', 'pdb_supplier_orders', 'nouvelle')) { $this->view('shop-dashboard/index', $screen); return; }
        header('Location: ' . ROOT . '/material-orders/pending' . (isset($_GET['classic']) ? '?classic=1' : ''), true, 302);
    }

    public function realised()
    {
        if ($screen = ShopDashboardScreen::data('supplier-orders', 'pdb_supplier_orders', 'recues')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['realised_orders'] = $this->safeFetch([$this->materialOrderService, 'getByStatus'], $this->errors, [['DELIVERED']]);

        //sort by delivered_on
        usort($data['realised_orders'], function ($a, $b) {
            return strtotime($b->getDeliveredOnDate()) - strtotime($a->getDeliveredOnDate());
        });

        $data['ordered_materials'] = $this->safeFetch([$this->materialOrderService, 'getOrderedMaterials'], $this->errors, []);

        $this->view("order/realised", $data);
    }

    public function ajaxGetRealisedByMaterial()
    {
        $request = Request::createFromGlobals();
        $idMaterial = (int) $request->query->get('id_material', 0);

        if ($idMaterial <= 0) {
            return $this->json(['data' => [], 'ok' => false], 400);
        }

        $orders = $this->safeFetch(
            [$this->materialOrderService, 'getByStatus'],
            $this->errors,
            [['DELIVERED'], $idMaterial]
        );

        usort($orders, function ($a, $b) {
            return strtotime($b->getDeliveredOnDate()) - strtotime($a->getDeliveredOnDate());
        });

        return $this->json(['data' => array_map(fn($o) => $o->jsonSerialize(), $orders), 'ok' => true]);
    }

    public function delivery($idOrder)
    {
        $data['order'] = $this->safeFetch([$this->materialOrderService, 'getWithProductsAndInTransit'], $this->errors, $idOrder);
        if (!$data['order'] || $data['order']->getGrouped() !== null) {
            $this->view("order/delivery", $data);
            return;
        }
        $data['order']->sortProducts('material_name');
        $data['managed_open_prices']=[];
        foreach ($this->safeFetch([$this->materialService,'getByShop'],$this->errors,[]) as $material) {
            if($material->getSourceType()==='OPEN' && $material->getSuggestedBaseUnitPriceNet()!==null) $data['managed_open_prices'][$material->getId()]=$material->getSuggestedBaseUnitPriceNet();
        }

        $this->view("order/delivery", $data);
    }


    public function order($idSupplier)
    {
        $data['supplier'] = $this->safeFetch([$this->supplierService, 'getById'], $this->errors, $idSupplier);

        $data['order_days'] = $this->safeFetch([$this->supplierService, 'getDeliveryTerms'], $this->errors, $idSupplier);

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("order/new", $data);
    }

    #[Route('GET', '/material-suppliers/{id:\d+}/orders/new')]
    public function orderBySupplierCreator($id)
    {
        $supplier      = $this->safeFetch([$this->supplierService, 'getById'], $this->errors, [$id, true]);
        $orderConfig   = null;
        $deliveryTerms = null;

        try {
            $orderConfig = $this->configRepo->getOrderConfig((int) $id);
        } catch (\Throwable $e) {
            $this->warnings[] = panelMessage('supplier_config_failed');
        }

        // Les jours et le delai sont ceux du magasin connecte. Le delivery_terms d'order-config est celui d'un autre
        // magasin : il n'est plus lu ici.
        try {
            $deliveryTerms = $this->supplierService->getDeliveryTerms((int) $id);
        } catch (\Throwable $e) {
            $this->warnings[] = panelMessage('delivery_terms_failed');
        }

        $data['supplier']      = $supplier;
        $data['orderConfig']   = $orderConfig;
        $data['deliveryTerms'] = $deliveryTerms;

        $this->view("order/new_by_supplier", $data);
    }

    /**
     * AJAX: dane Kroku 1 — stock-minimum przefiltrowane po dostawcy.
     * GET /ajax/material-suppliers/{id}/orders/new/items
     */
    public function ajaxGetWizardStockItems($id)
    {
        $request = Request::createFromGlobals();

        $params = [
            'requisition_period_days' => (int) $request->query->get('requisition_period_days', 7),
            'beginning_of_period'     => $request->query->get('beginning_of_period', date('Y-m-d')),
            'sales_forecast'          => (int) $request->query->get('sales_forecast', 100),
        ];

        $items = $this->materialRequisitionService->getStockMinimumBySupplier((int) $id, $params);

        $result = array_map(function ($item) {
            $pack = $item->getDefaultPack();
            $packSize = $pack ? (float) $pack->getPackageSizeInBaseUnit() : 1;
            $qtyToOrder = (float) $item->getQtyToOrder();

            $stockMinimumPacks = $packSize > 0 ? (int) ceil($qtyToOrder / $packSize) : 0;
            $stockMinimumUnits = $stockMinimumPacks * $packSize;

            return [
                'id_material'          => $item->getIdMaterial(),
                'material_name'        => $item->getMaterialName(),
                'id_category'          => $item->getIdCategory(),
                'category_name'        => $item->getCategoryName(),
                'usage_period'         => $item->getUsagePeriod(),
                'in_stock_quantity'    => $item->getInStockQuantity(),
                'forecasted_usage'     => $item->getForecastedUsage(),
                'minimum_quantity'     => $item->getMinimumQuantity(),
                'qty_to_order'         => $qtyToOrder,
                'id_unit'              => $item->getIdUnit(),
                'unit_name'            => $item->getUnitName(),
                'base_unit_price_net'  => $item->getBaseUnitPriceNet(),
                'vat_rate'             => $item->getVatRate(),
                'base_unit_price_gross'=> $item->getBaseUnitPriceGross(),
                'catalog_position_id'  => $item->getCatalogPositionId(),
                'supplier_sku'         => $item->getSupplierSku(),
                'supplier_product_active' => $item->getSupplierProductActive(),
                'photo_url'             => $item->getPhotoUrl(),
                'pack'                 => $pack ? [
                    'id'        => $pack->getId(),
                    'pack_size' => $packSize,
                    'unit'      => $item->getUnitName(),
                    'price_net' => $pack->getPackPriceNet(),
                ] : null,
                'stock_minimum_packs'  => $stockMinimumPacks,
                'stock_minimum_units'  => $stockMinimumUnits,
                'availability_periods'     => $item->getAvailabilityPeriods(),
                'availability_period_ids'  => array_map(
                    fn($p) => (int) $p['id'],
                    $item->getAvailabilityPeriods()
                ),
                'supplier_availability_periods' => $item->getSupplierAvailabilityPeriods(),
                'supplier_availability_period_ids' => array_map(
                    fn($p) => (int) $p['id'],
                    $item->getSupplierAvailabilityPeriods()
                ),
                'supplier_availability_mode' => $item->getSupplierAvailabilityMode(),
                'supplier_stock_mode' => $item->getSupplierStockMode(),
                'supplier_available_packs' => $item->getSupplierAvailablePacks(),
            ];
        }, $items);

        return $this->json(['data' => $result, 'ok' => true]);
    }

    /**
     * AJAX: złóż zamówienie bezpośrednio (Krok 4).
     * POST /ajax/material-suppliers/{id}/orders/new
     */
    public function ajaxSubmitOrder($id)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if (empty($data)) {
            return $this->json(['ok' => false, 'message' => panelMessage('no_data')], 400);
        }

        $resp = $this->materialOrderService->insertFromWizard((int) $id, $data);
        return $this->json($resp, $resp['code'] ?? 200);
    }


    public function getMaterialListToOrder($idSupplier)
    {
        $request = Request::createFromGlobals();
        $deliveryDate = $request->query->get('delivery_date');

        if(is_null($deliveryDate)){
            return $this->json([], 404);
        }

        $resp = $this->materialService->getMaterialsToOrderBySupplier($idSupplier, $deliveryDate);
        if(!empty($resp)){
            $resp = $this->materialService->groupMaterialsByCategory($resp);
        }
        return $this->json($resp);
    }

    public function ajaxGetDeliveredOrderSummary($idOrder)
    {
        $resp = $this->materialOrderService->getDeliveredOrderSummary($idOrder);
        return $this->json($resp);
    }

    public function insertOrder($idSupplier)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialOrderService->insert($idSupplier, $data);
        return $this->json($resp, $resp['code']);
    }

    public function saveDelivery($idOrder)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialOrderService->saveDelivery($idOrder, $data);
        return $this->json($resp, $resp['code']);
    }

    public function sendEmail($idOrder)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->emailService->sendMaterialOrder($idOrder, $data);
        return $this->json($resp, $resp['code']);
    }

//    public function sendToProduction($idOrder)
//    {
//        $request = Request::createFromGlobals();
//        $data    = $this->getJson($request);
//
//        if(empty($data)){
//            return $this->json([], 404);
//        }
//
//        $resp = $this->materialOrderService->sendToProduction($idOrder, $data);
//        return $this->json($resp, $resp['code']);
//    }

    public function update($idOrder)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialOrderService->patch($idOrder, $data);
        return $this->json($resp, $resp['code']);
    }

    public function getOrderProformaPresignedURL($idOrder)
    {
        $resp = $this->materialOrderService->getOrderProformaPresignedURL($idOrder);
        return $this->json($resp, $resp['code']);
    }

    public function getOrderDocument($idOrder)
    {
        $resp = $this->materialOrderService->getPDFData($idOrder);
        if (!$resp['success']) {
            // jeżeli coś poszło nie tak, zwracamy JSON z kodem błędu
            return $this->json($resp, $resp['code']);
        }

        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function getSupplementDocument(int $idOrder)
    {
        $resp = $this->materialOrderService->getSupplementPDFData($idOrder);
        if (!$resp['success']) {
            return $this->json($resp, $resp['code']);
        }
        $pdfData  = $resp['data'];
        $filename = htmlspecialchars($resp['filename']);
        return new Response(
            $pdfData,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length'      => strlen($pdfData),
            ]
        );
    }

    public function ajaxArchiveSupplementOrder(int $idOrder)
    {
        $resp = $this->materialOrderService->archiveSupplementOrder($idOrder);
        return $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500));
    }

    public function ajaxGetSupplierFulfillment(int $idOrder)
    {
        $resp = $this->materialOrderService->getSupplierFulfillment((int) $idOrder);
        return $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500));
    }

    public function ajaxGetSupplierFulfillmentDocuments(int $idOrder)
    {
        $resp = $this->materialOrderService->getSupplierFulfillmentDocuments((int) $idOrder);
        return $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500));
    }

    public function ajaxGetSupplierFulfillmentCmrStatus(int $idOrder)
    {
        $resp = $this->materialOrderService->getSupplierFulfillmentCmrStatus((int) $idOrder);
        return $this->json($resp, $resp['code'] ?? ($resp['success'] ? 200 : 500));
    }

    public function getSupplierFulfillmentDocument(int $idOrder, int $documentId)
    {
        $resp = $this->materialOrderService->getSupplierFulfillmentDocument((int) $idOrder, (int) $documentId);
        if (!$resp['success']) {
            return $this->json($resp, $resp['code'] ?? 500);
        }

        $pdfData = $resp['data'];
        $filename = htmlspecialchars($resp['filename'] ?: "material_order_{$idOrder}_document_{$documentId}.pdf");

        return new Response(
            $pdfData,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => "attachment; filename={$filename}",
                'Content-Length' => strlen($pdfData),
            ]
        );
    }
}
