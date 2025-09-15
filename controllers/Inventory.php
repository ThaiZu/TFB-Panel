<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;

class Inventory extends Controller
{
    private $productService;
    private $materialInventoryService;
    private $unitService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->productService = $serviceFactory->createProductService();
        $this->materialInventoryService = $serviceFactory->createMaterialInventoryService();
        $this->unitService = $serviceFactory->createUnitService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function product($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "update"){

            $data['products'] = $this->productService->getAvailableToSale();

        } else {
        }



        $this->view("production/inventory", $data);
    }

    public function material($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "status"){


        } else {

            $data['rows'] = $this->materialInventoryService->getStockLevelsSplittedByCategory();
            $data['units'] = $this->unitService->getAll();

        }



        $this->view("inventory/inventory", $data);
    }

    public function updateMaterialStockMinimum()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->materialInventoryService->patch($data['id_material'], $data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function eraseInventory()
    {
        $response = $this->materialInventoryService->eraseInventory();
        return $this->json($response, $response['code']);
    }

}