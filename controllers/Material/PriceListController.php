<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class PriceListController extends Controller
{
    private $materialService;
    private $materialSupplierService;
    private $materialOrderService;
    private $materialPriceService;


    public function __construct(ServiceFactory $serviceFactory) {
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


    public function recalcAvgPrice()
    {
        $resp = $this->materialPriceService->recalcAvgPrice();
        return $this->json($resp, $resp['code']);
    }



}