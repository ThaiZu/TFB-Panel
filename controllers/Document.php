<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;
use App\User\Services\InvoiceService;
use Symfony\Component\HttpFoundation\Request;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class Document extends Controller
{
    private InvoiceService $invoiceService;
    private $transactionService;
    private $zDocService;
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->invoiceService = $serviceFactory->createInvoiceService();
        $this->transactionService = $serviceFactory->createTransactionService();
        $this->zDocService = $serviceFactory->createZDocService();
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function index()
    {
        $this->view("document/dashboard");
    }

    public function invoice($action = null, $id = null)
    {
        $page = ['pending' => 'afacturer', 'overview' => 'documents'][$action] ?? null;
        if ($page !== null && $screen = ShopDashboardScreen::data('invoices', 'pdb_invoices', $page)) { $this->view('shop-dashboard/index', $screen); return; }
        $data['action'] = $action;

        if($action == "pending"){
            $clients = $this->transactionService->getSplittedClientsOfPendingToInvoice();
            $data['b2b_clients'] = $clients['b2b'];
            $data['b2c_clients'] = $clients['b2c'];
        }
        else if($action == "generated"){
//            $clients = $this->invoiceService->getSplittedClientsWithInvoice();
//
//            $data['unique_b2b_clients'] = $clients['b2b_client'];
//            $data['unique_b2c_clients'] = $clients['b2c_client'];
//
//            $invoice_dates = $this->invoiceService->getInvoiceDates();
//            $data['invoice_dates'] = $invoice_dates['dates'];
//            $data['invoice_year_months'] = $invoice_dates['year_months'];
//            $data['invoice_years'] = $invoice_dates['years'];


        }
        else if($action == "download"){
            $data['id_invoice'] = $id;
        }
        else if($action == "unpaid"){
            $clients = $this->invoiceService->getSplittedClientsWithUnpaidInvoice();

            $data['unique_b2b_clients'] = $clients['b2b_client'];
            $data['unique_b2c_clients'] = $clients['b2c_client'];
        }
        else if($action == "overview"){

        }
        else if($action == "edit"){
            $data['invoice_data'] = $this->invoiceService->getInvoiceData($id)['data'];

            if($_SERVER['REQUEST_METHOD'] == "POST") {
                $_POST['id'] = $id;
                $response = $this->invoiceService->patch($id, $_POST);

                if($response['success']){
                    redirect('invoices/generated');
                } else {
                    $data['errors'] = ['error' => "TRANS:Error"];
                }
            }

        }else if($action == "monthly"){
            if(isset($id)){
                $this->invoiceService->displayOverviewMonthYear($id);
            }
        }
        else if($action == "pdf"){
            if(isset($id)){
                $this->invoiceService->displayInvoice($id);
            }
        } else {

        }

        $this->view("document/invoice", $data);
    }

    public function deferral($action = null, $id = null)
    {
        if ($action === 'pending' && $screen = ShopDashboardScreen::data('invoices', 'pdb_invoices', 'differes')) { $this->view('shop-dashboard/index', $screen); return; }
        $data['action'] = $action;

        if($action == "pending"){
            $data['clients'] = $this->transactionService->getListOfClientsWithDeferralPayment();
        }
        else if($action == "generated"){
            $data['unique_b2b_clients'] = $this->invoiceService->getUniqueB2BClientsWithGeneratedDeferral();
        }
        else if($action == "download"){
            $data['id_invoice'] = $id;
        }
        else if($action == "pdf"){
            if(isset($id)){
                $this->invoiceService->displayDeferral($id);
            }
        } else {

        }

        $this->view("document/deferral", $data);
    }

    public function docx($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "generate"){

        }
        else if($action == "daily"){
            if(isset($id)){
                $this->zDocService->displayZDocDaily($id);
            }
        }
        else if($action == "monthly"){
            if(isset($id)){
                $this->zDocService->displayZDocMonthYear($id);
            }
        }else {

        }

        $this->view("document/docx", $data);
    }

    public function getNonGeneratedInvoiceTicketByClient($id_client)
    {
        $response = $this->transactionService->getNotGeneratedInvoiceTicketsByClient($id_client);
        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getDeferralForB2BClient($id_client)
    {
        $response = $this->transactionService->getDeferralTicketsByClient($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function generateInvoiceFromTicket()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->invoiceService->generateFromTicket($data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function generateInvoiceFromDeferral()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->invoiceService->generateFromDeferral($data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getClientInvoices($id_client)
    {
        $response = $this->invoiceService->getClientInvoices($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getClientUnpaidInvoices($id_client)
    {
        $response = $this->invoiceService->getClientUnpaidInvoices($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getInvoicesByDate($date)
    {
        try {
            $response = $this->invoiceService->getClientInvoicesByDate($date);
        } catch (\RuntimeException $error) {
            http_response_code(502);
            $response = ['error'=>'INVOICE_LIST_UNAVAILABLE'];
        }

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function getDeferralsByB2BClient($id_client)
    {
        $response = $this->invoiceService->getDeferralsByB2CClient($id_client);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function paidDeferral()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->invoiceService->paidDeferral($data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }


    public function getGroupedInvoices()
    {
        // Pobierz dane z POST (w tym przypadku JSON)
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true); // $data zawiera ID faktur
        }

        $response = $this->invoiceService->getGroupedInvoicesPDF($data);
        if ($response['success']) {
            echo $response['data'];
        } else {
            echo json_encode($response);
        }
    }

    public function sendInvoiceByEmail()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true); // $data zawiera ID faktur
        }

        $response = $this->emailService->sendInvoice($data['id_invoice']);

        echo json_encode($response['success']);
    }

}