<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\EmailService;
use App\User\Services\MaterialRequisitionService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    private $materialService;
    private $supplierService;
    private $materialOrderService;
    private MaterialRequisitionService $materialRequisitionService;
    private EmailService $emailService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
        $this->materialOrderService = $serviceFactory->createMaterialOrderService();
        $this->materialRequisitionService = $serviceFactory->createMaterialRequisitionService();
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }


    public function pending()
    {
        $orders = $this->safeFetch([$this->materialOrderService, 'getByStatus'], $this->warnings, [['NEW', 'IN_TRANSIT']]);
        $splittedOrders = $this->materialOrderService->splitBySupplierType($orders);
        $data['ordersFromIntegrated'] = $splittedOrders['integrated'];
        $data['ordersFromStandard'] = $splittedOrders['standard'];

        $this->view("order/pending", $data);
    }


    public function realised()
    {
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
        $data['order']->sortProducts('material_name');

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
}