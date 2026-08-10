<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\MaterialService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MaterialController extends Controller
{
    private MaterialService $materialService;
    private $materialInventoryService;
    private $materialSupplierService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->materialInventoryService = $serviceFactory->createMaterialInventoryService();
        $this->materialSupplierService = $serviceFactory->createMaterialSupplierService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['materials'] = $this->materialService->getByShop();
        $data['material_suppliers'] = $this->safeFetch([$this->materialSupplierService, 'getAll'], $this->errors);

        $this->view('material/material/manage', $data);
    }

    public function pricing()
    {
        $data['materials'] = $this->materialService->getByShop();
        $this->view("material/stocktaking/scanner", []);
    }

    public function priceHistory($idMaterial)
    {
        $data['material'] = $this->safeFetch([$this->materialService, 'getById'], $this->errors, $idMaterial);
        $data['errors'] = $this->errors;
        $this->view('material/material/price_history_placeholder', $data);
    }


}
