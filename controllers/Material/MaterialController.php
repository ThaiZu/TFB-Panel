<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\MaterialService;
use App\User\Services\Material\Price\PriceListService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class MaterialController extends Controller
{
    private MaterialService $materialService;
    private $materialInventoryService;
    private $materialSupplierService;
    private PriceListService $priceListService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->materialInventoryService = $serviceFactory->createMaterialInventoryService();
        $this->materialSupplierService = $serviceFactory->createMaterialSupplierService();
        $this->priceListService = $serviceFactory->createPriceListService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        if ($screen = ShopDashboardScreen::data('materials', 'pdb_materials', 'matieres')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['materials'] = $this->materialService->getByShop();
        $data['material_suppliers'] = $this->safeFetch([$this->materialSupplierService, 'getAll'], $this->errors);

        $this->view('material/material/manage', $data);
    }


    public function priceList()
    {
        if ($screen = ShopDashboardScreen::data('materials', 'pdb_materials', 'tarifs')) { $this->view('shop-dashboard/index', $screen); return; }
        $suppliers = $this->safeFetch([$this->materialSupplierService, 'getAll'], $this->warnings);
        if (!is_array($suppliers)) {
            $suppliers = [];
        }

        $data['materials'] = $this->safeFetch([$this->materialService, 'getByShop'], $this->warnings);
        if (!is_array($data['materials'])) {
            $data['materials'] = [];
        }
        $data['suppliers'] = $suppliers;
        $data['schedule'] = $this->safeFetch([$this->priceListService, 'getGroupedGlobalPriceSchedule'], $this->warnings, [$suppliers]);
        if (!is_array($data['schedule'])) {
            $data['schedule'] = [];
        }
        $data['warnings'] = $this->warnings;
        $data['errors'] = $this->errors;

        $this->view('material/material/price_list', $data);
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
