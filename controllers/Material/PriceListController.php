<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Material\Price\PriceListService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PriceListController extends Controller
{
    private $materialService;
    private $materialSupplierService;
    private $materialOrderService;
    private $materialPriceService;


    public function __construct(ServiceFactory $serviceFactory,
    private PriceListService $priceListService) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->materialSupplierService = $serviceFactory->createMaterialSupplierService();
        $this->materialOrderService = $serviceFactory->createMaterialOrderService();
        $this->materialPriceService = $serviceFactory->createMaterialPriceService();
    }


    public function priceListBySupplier($idSupplier)
    {
        $data['materials'] = $this->materialSupplierService->getMaterialsBySupplier($idSupplier);
        $data['supplier'] = $this->materialSupplierService->getById($idSupplier);

        $this->view("material/price/by_supplier", $data);
    }

    public function priceSchedule($idSupplier)
    {
        $idSupplier = (int) $idSupplier;
        $data['supplier']    = $this->materialSupplierService->getById($idSupplier);
        $data['schedule']    = $this->safeFetch([$this->priceListService, 'getPriceListSchedule'], $this->warnings, [$idSupplier]);
        $data['id_supplier'] = $idSupplier;
        $this->view("material/price/price_schedule", $data);
    }


    public function recalcAvgPrice()
    {
        $resp = $this->materialPriceService->recalcAvgPrice();
        return $this->json($resp, $resp['code']);
    }


    public function ajaxGetPriceListBySupplier($idSupplier)
    {
        $resp = $this->priceListService->getPriceListPDF($idSupplier);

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