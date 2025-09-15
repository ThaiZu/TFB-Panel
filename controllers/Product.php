<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;
use App\User\Services\ProductService;

class Product extends Controller
{
    private ProductService $productService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function pricing($action = null, $id = null)
    {
        $data['action'] = $action;

        $data['products'] = $this->productService->getAvailableToSale();

        $this->view('product/pricing', $data);
    }


}