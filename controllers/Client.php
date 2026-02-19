<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;
use App\User\Services\ClientService;

class Client extends Controller
{
    private ClientService $clientService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->clientService = $serviceFactory->createClientService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function b2b($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new"){

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $response = $this->clientService->insertB2B($_POST);

                if($response['success']){
                    redirect('Client/b2b');
                }
            }

        }
        else {
            $data['clients'] = $this->clientService->getB2BClients();
        }

        $this->view("client/b2b", $data);
    }

    public function b2c($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new"){

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $response = $this->clientService->insertB2C($_POST);

                if($response['success']){
                    redirect('Client/b2c');
                }
            }

        }
        else {
            $data['clients'] = $this->clientService->getB2CClients();

        }

        $this->view("client/b2c", $data);
    }



    public function getClientById($id_client)
    {
        $response = $this->clientService->getById($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function updateClient($id_client)
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $data['id'] = $id_client;

        $response = $this->clientService->patch($data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }

    public function deleteClient($id_client)
    {
        $response = $this->clientService->delete($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getClientByVatId($tax_number)
    {
        $response = $this->clientService->getClientByVatId($tax_number);

        header('Content-Type: application/json');
        echo json_encode($response);
    }
}