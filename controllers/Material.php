<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;

class Material extends Controller
{
    private $materialService;
    private $supplierService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function purchase($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "supplier"){
            $data['materials'] = $this->materialService->getAll();

        } else {
            $data['suppliers'] = $this->safeFetch([$this->supplierService, 'getAll'], $this->errors);
        }
        $this->view('material/purchase', $data);
    }

    public function order($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "test"){

        } else {
            $data['suppliers'] = $this->safeFetch([$this->supplierService, 'getAll'], $this->errors);
        }

        $this->view('material/order', $data);
    }

    public function manage($action = null, $id = null)
    {
        $data['action'] = $action;

        $data['materials'] = $this->materialService->getAll();

        $this->view('material/manage', $data);
    }

}