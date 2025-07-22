<?php

namespace App\User\Repositories;

use App\User\Models\ClientModel;
use App\User\Models\InvoiceModel;
use App\User\Models\TransactionModel;

class InvoiceRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function generateFromTicket($data) {
        return $this->apiClient->post("/shops/{$data['id_shop']}/clients/{$data['id_client']}/transactions/generate-invoice", $data);
    }

    public function generateFromDeferral($data) {
        return $this->apiClient->post("/shops/{$data['id_shop']}/clients/{$data['id_client']}/transactions/generate-deferral", $data);
    }

    public function getClientsWithInvoice($id_shop)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/invoices/clients");

        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceClientData){
                $clients[] = new ClientModel($invoiceClientData);
            }
        }
        return $clients;
    }

    public function getClientsWithUnpaidInvoice($id_shop)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/unpaid-invoices/clients");

        $clients = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceClientData){
                $clients[] = new ClientModel($invoiceClientData);
            }
        }
        return $clients;
    }


    public function getB2BInvoices($id_shop)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/b2b-clients/invoices");

        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getB2BDeferrals($id_shop)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/b2b-clients/deferrals");

        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getInvoiceDates($id_shop)
    {
        return $this->apiClient->get("/shops/{$id_shop}/invoices/dates");
    }

    public function getB2CInvoices($id_shop)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/b2c-clients/invoices");
        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getInvoicePDF($id_invoice)
    {
        return $this->apiClient->get("/invoices/{$id_invoice}/document", false);
    }

    public function getInvoiceData($id_invoice)
    {
        return $this->apiClient->get("/invoices/{$id_invoice}");
    }

    public function getDeferralPDF($id_invoice)
    {
        return $this->apiClient->get("/invoices/{$id_invoice}/document", false);
    }


    public function paidDeferral($data)
    {
        return $this->apiClient->patch("/deferral/{$data['id']}/paid", $data);
    }

    public function patch($data)
    {
        return $this->apiClient->patch("/invoices/{$data['id']}", $data);
    }

    public function getDeferralsByB2BClient($id_shop, $id_client)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/b2b-client/{$id_client}/deferrals");
        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getClientInvoices($id_shop, $id_client)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/clients/{$id_client}/invoices");

        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getClientUnpaidInvoices($id_shop, $id_client)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/clients/{$id_client}/unpaid-invoices");

        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }


    public function getClientInvoicesByDate($id_shop, $date)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/invoices?date={$date}");

        $invoices = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $invoiceData){
                $invoices[] = new InvoiceModel($invoiceData);
            }
        }
        return $invoices;
    }

    public function getGroupedInvoicesPDF($invoices)
    {
        return $this->apiClient->postToGetMultiplePDF("/invoices/zip", $invoices);
    }

    public function getInovicesOverviewMonthYearPDF($year, $month, $idShop)
    {
        return $this->apiClient->get("/shops/$idShop/invoices/summary?period=$year-$month", false);
    }

}