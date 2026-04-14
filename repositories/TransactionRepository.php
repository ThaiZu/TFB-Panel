<?php

namespace App\User\Repositories;

use App\User\Models\ClientModel;
use App\User\Models\TransactionModel;

class TransactionRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getByShopAndDate($id_shop, $date) {
        $date = $date ? "?date={$date}" : '';
        $response = $this->apiClient->get("/shops/{$id_shop}/transactions{$date}");

        $data = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $transactionData){
                $data[] = new TransactionModel($transactionData);
            }
        }
        return $data;
    }

    public function patch($id, $data) {

        return $this->apiClient->patch("/transactions/$id", $data);
    }


    public function getToInvoice($id_shop)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/transactions/invoice-pending");
        $transactions = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $b2bData){
                $transactions[] = new TransactionModel($b2bData);
            }
        }

        return $transactions;
    }

    public function getClientsWaitingForInvoice($id_shop)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/clients/invoice-pending");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new ClientModel($object);
            }
        }

        return $objects;
    }

    public function getNotGeneratedInvoiceTicketsByB2BId($id_shop, $id_b2b_client)
    {
        $response = $this->apiClient->get("/franchise/{$id_shop}/b2b-client/{$id_b2b_client}/transactions/invoice-pending");
        $transactions = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $b2bData){
                $transactions[] = new TransactionModel($b2bData);
            }
        }

        return $transactions;
    }

    public function getNotGeneratedInvoiceTicketsByClient($id_shop, $id_client)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/clients/{$id_client}/transactions/invoice-pending");
        $transactions = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $b2bData){
                $transactions[] = new TransactionModel($b2bData);
            }
        }

        return $transactions;
    }

    public function getDeferralTicketsByClient($idShop, $idClient)
    {
        $response = $this->apiClient->get("/shops/$idShop/clients/$idClient/transactions/deferral-pending");
        $transactions = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $b2bData){
                $transactions[] = new TransactionModel($b2bData);
            }
        }

        return $transactions;
    }

    public function getDeferral($id_shop)
    {
        $response = $this->apiClient->get("/shops/{$id_shop}/transactions/deferral/invoice-pending");
        $transactions = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $b2bData){
                $transactions[] = new TransactionModel($b2bData);
            }
        }

        return $transactions;
    }

    public function getClientsWaitingForDeferral($idShop)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/clients/deferral-pending");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new ClientModel($object);
            }
        }

        return $objects;
    }

    public function getById($id, $includeProducts) {
        $includeProducts = $includeProducts ? '?include=products' : '';

        $response = $this->apiClient->get("/transactions/{$id}{$includeProducts}");

        return $response['data'] ? new TransactionModel($response['data']) : null;
    }

    /**
     * Fetches the receipt PDF binary from the API for a given transaction.
     * Returns array with keys 'data' (binary PDF), 'filename', 'success', 'code'.
     */
    public function getReceiptPdf(int $id): array
    {
        return $this->apiClient->get("/transactions/{$id}/receipt", false);
    }

}