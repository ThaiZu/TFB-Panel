<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;

class Sales extends Controller
{
    private $transactionService;
    private $transactionProductService;
    private $clientService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->transactionService = $serviceFactory->createTransactionService();
        $this->transactionProductService = $serviceFactory->createTransactionProductService();
        $this->clientService = $serviceFactory->createClientService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function transactions($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "edit") {


        }
        else {
            $data['b2b_clients'] = $this->clientService->getB2BClients();
            $data['b2c_clients'] = $this->clientService->getB2CClients();
        }

        $this->view("sales/transactions", $data);
    }




    public function assignTransaction()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->transactionService->patch($data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }


    public function changeTransactionInvoicingStatus()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->transactionService->patch($data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }

    public function updateTransactionProducts($idTransaction)
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->transactionProductService->update($idTransaction, $data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }


    public function getTransactionData($id_transaction)
    {
        $response = $this->transactionService->getById($id_transaction);
        header('Content-Type: application/json');
        echo json_encode($response);
    }

}