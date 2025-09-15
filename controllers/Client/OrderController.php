<?php
namespace App\User\Controllers\Client;

use App\User\Controllers\Controller;
use App\User\Services\ClientOrderService;
use App\User\Services\ClientService;
use App\User\Services\ProductService;
use Symfony\Component\HttpFoundation\Request;

class OrderController extends Controller
{
    private ClientOrderService $clientOrderService;
    private ProductService $productService;
    private ClientService $clientService;

    public function __construct($serviceFactory)
    {
        $this->clientOrderService = $serviceFactory->createClientOrderService();
        $this->productService = $serviceFactory->createProductService();
        $this->clientService = $serviceFactory->createClientService();
    }

    public function manage()
    {
        // Ustaw domyślne wartości
        $filters = [
            'date_from' => date('Y-m-d'),
            'date_to'   => date('Y-m-d'),
        ];

        // Dodaj inne możliwe filtry, jeśli występują w $_GET
        if (!empty($_GET['client_name'])) {
            $filters['client_name'] = trim($_GET['client_name']);
        }

        if (!empty($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }

        if (!empty($_GET['date_from'])) {
            $filters['date_from'] = $_GET['date_from'];
        }

        if (!empty($_GET['date_to'])) {
            $filters['date_to'] = $_GET['date_to'];
        }

        if (!empty($_GET['id_client'])) {
            $filters['id_client'] = $_GET['id_client'];
        }

        $data['orders'] = $this->safeFetch([$this->clientOrderService, 'getForShop'], $this->warnings, [$filters, true]);
        $data['groupedOrders'] = $this->clientOrderService->groupByStatus($data['orders']);
        $data['orderStatuses'] = $this->clientOrderService->getOrderStatuses();

        $data['ordersById'] = [];
        foreach ($data['orders'] as $order) {
            $data['ordersById'][$order->getId()] = $order; // albo ->jsonSerialize()
        }



        $data['b2b_clients'] = $this->safeFetch([$this->clientService, 'getB2BClients'], $this->warnings);
        $data['b2c_clients'] = $this->safeFetch([$this->clientService, 'getB2CClients'], $this->warnings);

        $data['clientsWithOrders'] = $this->safeFetch([$this->clientOrderService, 'getClientsWithOrder'], $this->warnings);

        $data['products'] = $this->safeFetch([$this->productService, 'getAvailableToSale'], $this->warnings);
        $this->view("client/order/orders", $data);
    }

    public function newOrder()
    {
        $data['b2b_clients'] = $this->safeFetch([$this->clientService, 'getB2BClients'], $this->warnings);
        $data['b2c_clients'] = $this->safeFetch([$this->clientService, 'getB2CClients'], $this->warnings);
        $data['products'] = $this->safeFetch([$this->productService, 'getAvailableToSale'], $this->warnings);

        $this->view("client/order/new", $data);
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

    public function insertOrder()
    {
        $request = Request::createFromGlobals();
        $data    = $this->getJson($request);

        if(empty($data)){
            return $this->json([], 404);
        }

        $resp = $this->clientOrderService->insert($data);
        return $this->json($resp, $resp['code']);
    }
}