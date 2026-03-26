<?php
namespace App\User\Controllers\Marketing;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Marketing\MarketingMaterialService;
use App\User\Services\Material\Price\PriceListService;

class MarketingMaterialController extends Controller
{
    private MarketingMaterialService $marketingMaterialService;
    private PriceListService $priceListService;
    private $materialSupplierService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->marketingMaterialService  = $serviceFactory->createMarketingMaterialService();
        $this->priceListService          = $serviceFactory->createPriceListService();
        $this->materialSupplierService   = $serviceFactory->createMaterialSupplierService();
    }

    public function overview()
    {
        $data['materials']  = $this->safeFetch([$this->marketingMaterialService, 'getForCurrentShop'], $this->warnings);
        $data['types']      = $this->safeFetch([$this->marketingMaterialService, 'getTypes'], $this->warnings);
        $data['suppliers']  = $this->safeFetch([$this->materialSupplierService, 'getAll'], $this->warnings);
        $this->view("marketing/materials/overview", $data);
    }

}

