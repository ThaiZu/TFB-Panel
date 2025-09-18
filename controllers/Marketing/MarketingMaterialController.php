<?php
namespace App\User\Controllers\Marketing;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\Marketing\MarketingMaterialService;
use App\User\Services\ShopService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MarketingMaterialController extends Controller
{

    private MarketingMaterialService $marketingMaterialService;
    private ShopService $shopService;

    public function __construct(
        ServiceFactory $serviceFactory
    )
    {
        $this->marketingMaterialService = $serviceFactory->createMarketingMaterialService();
        $this->shopService = $serviceFactory->createShopService();
    }

    public function overview()
    {
        $data['materials'] = $this->safeFetch([$this->marketingMaterialService, 'getForCurrentShop'], $this->warnings);
        $data['types'] = $this->safeFetch([$this->marketingMaterialService, 'getTypes'], $this->warnings);
        $this->view("marketing/materials/overview", $data);
    }
}