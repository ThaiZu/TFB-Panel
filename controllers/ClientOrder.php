<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;

class ClientOrder extends Controller
{
    private $clientOrderService;
    private $productService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->clientOrderService = $serviceFactory->createClientOrderService();
        $this->productService = $serviceFactory->createProductService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new"){
            $data['sale_products'] = $this->productService->getAvailableToSale();

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                if($response['success']){
                    redirect('Client/b2b');
                }
            }

        } else if($action == "edit") {

            $data['order'] = $this->clientOrderService->getById($id);
            $data['sale_products'] = $this->productService->getSortedByNameAvailableToSale();

            if ($_SERVER['REQUEST_METHOD'] == "POST") {

                $response = $this->clientOrderService->patch($id, $_POST);
                if ($response['success']) {
                    redirect('ClientOrder/orders');
                }
            }

        }
        else {

        }

        $this->view("client_order/manage", $data);
    }

    public function orders($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "unpicked"){
            $api_resp = $this->clientOrderService->getUnpickedOrders();
            $data['unpicked_orders'] = $api_resp['orders'];
            $data['unique_clients'] = $api_resp['unique_clients'];
            $data['rejection_reasons'] = $this->clientOrderService->getOrderRejectionReasons();

        }
        else {

        }

        $this->view("client_order/orders", $data);
    }

    public function update()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        if(isset($data['id_order_status']) && $data['id_order_status'] == 3){
            $data['id_issuing_employee'] = \GlobalRegistry::get('user')->getId();
            $data['issuing_timestamp'] = date('Y-m-d H:i:s');
        }

        $response = $this->clientOrderService->patch($data['id'], $data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }

    public function getById($id_order)
    {
        $response = $this->clientOrderService->getById($id_order);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getByPickUpDate($pick_up_date)
    {
        $response = $this->clientOrderService->getByPickUpDate($pick_up_date);

        header('Content-Type: application/json');
        echo json_encode($response);
    }
}