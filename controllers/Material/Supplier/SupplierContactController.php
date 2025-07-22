<?php

namespace App\User\Controllers\Material;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\MaterialSupplierContactService;
use App\User\Services\MaterialSupplierService;
use Symfony\Component\HttpFoundation\Request;

class SupplierContactController extends Controller
{
    private MaterialSupplierService $supplierService;
    private MaterialSupplierContactService $supplierContactService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
        $this->supplierContactService = $serviceFactory->createMaterialSupplierContactService();
    }

    public function manage($idSupplier)
    {
        $data['contacts'] = $this->supplierContactService->getBySupplierForCurrentShop($idSupplier);

        $data['supplier'] = $this->safeFetch([$this->supplierService, 'getById'], $this->errors, $idSupplier);


        $this->view('material/supplier/contact', $data);
    }

    public function insert()
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->supplierContactService->insert($data['id_supplier'], $data);
        return $this->json($response, $response['code']);
    }

    public function update($idContact)
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->supplierContactService->patch($idContact, $data);
        return $this->json($response, $response['code']);
    }

    public function delete($idContact)
    {
        $response = $this->supplierContactService->delete($idContact);
        return $this->json($response, $response['code']);
    }

    public function getBySupplier($idSupplier)
    {
        $response = $this->supplierContactService->getBySupplierForCurrentShop($idSupplier);
        return $this->json($response);
    }
}