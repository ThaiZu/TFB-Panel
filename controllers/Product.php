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

    public function updateSalePrice()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $checked_data = [];
        $checked_data['id_product'] = $data['id_product'] ?? null;
        $checked_data['portion_price'] = $data['portion_price'] ?? 0;


        $response = $this->productService->updateSalePrice($checked_data['id_product'], $checked_data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function updateSalesData()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $data['id_product'] = $data['id_product'] ?? null;


        $response = $this->productService->updateSalePrice($data['id_product'], $data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

}