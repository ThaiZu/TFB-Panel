<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;

class SupplierController extends Controller
{
    private $supplierService;
    private $materialService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->materialService = $serviceFactory->createMaterialService();
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['suppliers'] = $this->safeFetch([$this->supplierService, 'getAll'], $this->errors);

        $this->view('material/supplier/picker', $data);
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

    public function assignPack($idSupplier, $idMaterial)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $response = $this->supplierService->assignPack($idSupplier, $idMaterial, $data);
        return $this->json($response, $response['code']);
    }

    public function getByMaterial($idMaterial)
    {
        $response = $this->supplierService->getByMaterial($idMaterial);
        return $this->json($response);
    }

}