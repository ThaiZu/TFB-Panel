<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Routing\Route;
use App\User\Services\MaterialRequisitionService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class RequisitionController extends Controller
{
    private $materialService;
    private $supplierService;
    private $materialOrderService;
    private MaterialRequisitionService $materialRequisitionService;
    private ServiceFactory $serviceFactory;


    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
        $this->materialOrderService = $serviceFactory->createMaterialOrderService();
        $this->materialRequisitionService = $serviceFactory->createMaterialRequisitionService();
        $this->serviceFactory = $serviceFactory;
    }


    public function newRequisition()
    {

        $this->view("material/requisiton/new");
    }

    #[Route('GET', '/materials/requisitions')]
    public function requisitions()
    {
        if ($screen = ShopDashboardScreen::data('supplier-orders', 'pdb_supplier_orders', 'demandes')) { $this->view('shop-dashboard/index', $screen); return; }
        $pending_requisitions = $this->safeFetch([$this->materialRequisitionService, 'getByStatus'], $this->warnings, "PENDING");

//        if(!empty($pending_requisitions)){
//            foreach ($pending_requisitions as $requisition) {
//                $suppliers = $this->materialRequisitionService->getAvailableSuppliers($requisition->getMaterials());
//                $requisition->setAvailableSuppliers($suppliers);
//            }
//        }
        $data['pending_requisitions'] = $pending_requisitions;

        $this->view("material/requisiton/overview", $data);
    }

    public function convert($idRequisition)
    {
        $requisition = $this->safeFetch([$this->materialRequisitionService, 'getById'], $this->errors, $idRequisition);
        $splittedBySupplier = $this->materialRequisitionService->splitBySourceType($requisition->getMaterials());

        $data['open_grouped_by_supplier'] = $this->materialRequisitionService->groupBySupplier($splittedBySupplier['open']);
        $data['central_grouped_by_supplier'] = $this->materialRequisitionService->groupBySupplier($splittedBySupplier['central']);

        $data['suppliers'] = $this->supplierService->getAllWithDeliveryTerms();
        $data['requisition'] = $requisition;

        $this->view("material/requisiton/convert", $data);
    }


    #[Route('GET', '/materials/requisitions/{idRequisition:\d+}/suppliers/{idSupplier:\d+}')]
    public function convertBySupplier($idRequisition, $idSupplier)
    {
        $requisition = $this->safeFetch([$this->materialRequisitionService, 'getRequisitionByIdWithItemsBySupplier'], $this->errors, [$idRequisition, $idSupplier]);

        $supplier = $this->supplierService->getById($idSupplier, true);

        $data['requisition_grouped_data'] = $this->materialRequisitionService->getItemsBySupplier($requisition->getMaterials(), $idSupplier, $supplier);
        $data['supplier'] = $supplier;
        $data['requisition'] = $requisition;

        // Konfiguracja zamówieniowa dostawcy: minimalna wartość zamówienia + progi kosztów dostawy.
        // Używana przez panel JS do walidacji minimum i prezentacji kosztów dostawy.
        $orderConfigRepo = $this->serviceFactory->createMaterialSupplierOrderConfigRepository();
        $data['deliveryConfig'] = $orderConfigRepo->getOrderConfig((int) $idSupplier);

        $this->view("material/requisiton/convert_by_supplier", $data);
    }


    public function getRequisitionData()
    {
        if(!isset($_GET['requisition_period_days']) || !isset($_GET['beginning_of_period']) || !isset($_GET['sales_forecast']) || !isset($_GET['type_of_requisition'])) {
            return $this->json(["description" => "MISSING_DATA"], 404);
        }

        $data = [
            "requisition_period_days" => $_GET['requisition_period_days'],
            "beginning_of_period" => $_GET['beginning_of_period'],
            "sales_forecast" => $_GET['sales_forecast'],
            "type_of_requisition" => $_GET['type_of_requisition']
        ];

        $resp = $this->materialRequisitionService->getRequisitionData($data);

        return $this->json($resp);
    }

    public function insertRequisition()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialRequisitionService->insert($data);
        return $this->json($resp, $resp['code']);
    }


    public function updateRequisition($idRequisition)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialRequisitionService->update($idRequisition, $data);
        return $this->json($resp, $resp['code']);
    }

    public function convertToOrder($idRequisition)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->materialRequisitionService->convertToOrder($idRequisition, $data);
        return $this->json($resp, $resp['code']);
    }

    public function getRequisitionDocument($idRequisition)
    {
        $resp = $this->materialRequisitionService->getDocument($idRequisition);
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