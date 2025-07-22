<?php
namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Services\ClientOrderService;
use Symfony\Component\HttpFoundation\Request;

class OrderController extends Controller
{
    private ClientOrderService $clientOrderService;

    public function __construct($serviceFactory)
    {
        $this->clientOrderService = $serviceFactory->createClientOrderService();
    }

    public function manage()
    {
        $data['orders'] = $this->clientOrderService->getByPickUpDate(date('Y-m-d'));
        $this->view("client/order/manage", $data);
    }

    public function unpicked()
    {
        $data['orders'] = $this->clientOrderService->getByPickUpDate(date('Y-m-d'));
        $this->view("client/order/unpicked", $data);
    }


    public function update($idOrder)
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->clientOrderService->patch($idOrder, $data);
        return $this->json($resp, $resp['code']);
    }

    public function delete($idOrder)
    {
        $resp = $this->clientOrderService->delete($idOrder);
        return $this->json($resp, $resp['code']);
    }


}