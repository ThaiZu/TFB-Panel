<?php

namespace App\User\Controllers;

require_once 'vendor/autoload.php';  // Ścieżka do autoloadera Composera
use App\User\Core\ServiceFactory;
use App\User\Services\OfferService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class Offer extends Controller
{
    private OfferService $clientOfferService;
    private $productService;
    private $clientService;
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->clientOfferService = $serviceFactory->createClientOfferService();
        $this->productService = $serviceFactory->createProductService();
        $this->clientService = $serviceFactory->createClientService();
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function index()
    {
        $this->manage();
    }

    public function manage($action = null, $id = null)
    {
        if (!in_array($action, ['new', 'edit', 'delete'], true) && $screen = ShopDashboardScreen::data('offers', 'pdb_offers')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['action'] = $action;

        if($action == "new"){



            $data['products'] = $this->productService->getAvailableToSale();

            if($id == null){
                $data['b2b_clients'] = $this->clientService->getB2BClients();
                $data['b2c_clients'] = $this->clientService->getB2CClients();
            } else {
                $data['client'] = $this->clientService->getById($id);
            }

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $response = $this->clientOfferService->insert($_POST);

                if($response['success']){
                    redirect('Offer/manage');
                }
            }

        } else if($action == "edit"){
            $data['products'] = $this->productService->getAvailableToSale();
            $data['row'] = $this->clientOfferService->getById($id, true, true);

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $response = $this->clientOfferService->patch($id, $_POST);

                if($response['success']){
                    redirect('Offer/manage');
                }
            }

        } else if($action == "delete"){
            $data['row'] = $this->clientOfferService->getById($id, false, false);

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $response = $this->clientOfferService->delete($id);

                if($response['success']){
                    redirect('Offer/manage');
                }
            }

        }
        else {
            $data['rows'] = $this->clientOfferService->getAll(true, true);
        }

        $this->view("client/offer", $data);
    }

    public function economics($productId)
    {
        header('Content-Type: application/json');
        echo json_encode($this->productService->getEconomics((int)$productId, (string)($_GET['sale_price_gross'] ?? '')));
    }

    public function sendOfferByEmail()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true); // $data zawiera ID faktur
        }

        $response = $this->emailService->sendOffer($data['id']);

        echo json_encode($response['success']);
    }

}
