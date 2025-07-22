<?php

namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AllergenController extends Controller
{
    private $supplierService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->supplierService = $serviceFactory->createMaterialSupplierService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }


    public function newOrder()
    {

    }

    public function order($idSupplier)
    {
        $data['supplier'] = $this->supplierService->getById($idSupplier);
        $data['order_days'] = $this->supplierService->getDeliveryTerms($idSupplier);

        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view("order/order", $data);
    }


}