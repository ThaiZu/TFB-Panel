<?php
namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;

class InventoryController extends Controller
{
    private $productService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
    }

    public function ajaxUpdateInventory($idProduct)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->productService->updateQuantity($idProduct, $data);
        return $this->json($resp, $resp['code']);
    }
}