<?php

namespace App\User\Repositories;

use App\User\Models\ClientModel;
use App\User\Models\Invoice\CreditNote\CreditNoteCreatorModel;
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

    public function getCorrectionPDF($id)
    {
        return $this->apiClient->get("/corrections/{$id}/document", false);
    }

    public function getInvoiceData($id_invoice)
    {
        return $this->apiClient->get("/invoices/{$id_invoice}");
    }

    public function getById($id, $include = [], $withCorrections = false)
    {
        $query = "";

        if(!empty($include)){
            $includeStr = implode(',', $include);
            $query .= "?include={$includeStr}&with_corrections=" . ($withCorrections ? '1' : '0');
        }else {
            if($withCorrections)
                $query .= "?with_corrections=" . ($withCorrections ? '1' : '0');
        }

        $resp = $this->apiClient->get("/invoices/{$id}{$query}");

        if(!isset($resp['data']))
            return null;

        if(!isset($resp['data']['invoice']))
            return InvoiceModel::fromArray($resp['data'], $resp['data']['after_corrections'] ?? [] , $resp['data']['corrections'] ?? []);


        return InvoiceModel::fromArray($resp['data']['invoice'], $resp['data']['after_corrections'] ?? [] , $resp['data']['corrections'] ?? []);
    }

    public function getLatestCorrection($invoiceId)
    {
        $resp = $this->apiClient->get("/invoices/{$invoiceId}?target=credit_note");

        return $resp['data'] ? new CreditNoteCreatorModel($resp['data']) : null;
    }

    public function getDeferralPDF($id_invoice)
    {
        return $this->apiClient->get("/invoices/{$id_invoice}/document", false);
    }


    public function paidDeferral($data)
    {
        return $this->apiClient->patch("/deferral/{$data['id']}/paid", $data);
    }

    public function patch($id, $data)
    {
        return $this->apiClient->patch("/invoices/$id", $data);
    }

    public function saveInvoiceCorrection($id, $data)
    {
        return $this->apiClient->post("/invoices/$id/corrections", $data);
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

    public function sendInvoiceByPeppol($id)
    {
        return $this->apiClient->post("/invoices/$id/send/peppol", []);
    }

    public function sendCorrectionByPeppol($id)
    {
        return $this->apiClient->post("/corrections/$id/send/peppol", []);
    }
}