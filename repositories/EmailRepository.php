<?php

namespace App\User\Repositories;

use App\User\Models\EmailTemplateModel;

class EmailRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data) {
        return $this->apiClient->post("/email-template", $data);
    }

    public function getEmailTemplateByType($id_shop, $id_email_type)
    {
//        return $this->apiClient->get("/email-template?id_shop={$id_shop}&id_email_type={$id_email_type}");
        $response = $this->apiClient->get("/email-template?id_shop={$id_shop}&id_email_type={$id_email_type}");
        return $response['data'] ? new EmailTemplateModel($response['data'][0]) : null;
    }

    public function getReminderEmailTemplates($id_shop, $id_email_type)
    {
        $response = $this->apiClient->get("/email-template?id_shop={$id_shop}&id_email_type={$id_email_type}");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $data){
                $objects[] = new EmailTemplateModel($data);
            }
        }
        return $objects;
    }

    public function patch($data) {
        return $this->apiClient->patch("/email-template/{$data['id']}", $data);
    }

    public function sendInvoice($id_invoice, $data) {
        return $this->apiClient->post("/invoices/{$id_invoice}/email", $data);
    }

    public function sendOffer($id_invoice, $data) {
        return $this->apiClient->post("/offers/{$id_invoice}/email", $data);
    }

    public function sendMaterialOrder($idOrder, $data) {
        return $this->apiClient->post("/orders/{$idOrder}/email", $data);
    }

    public function sendSoftPaymentReminder($idClient, $data) {
        return $this->apiClient->post("/client/{$idClient}/invoices/reminders/soft", $data);
    }

    public function sendHardPaymentReminder($idClient, $data) {
        return $this->apiClient->post("/client/{$idClient}/invoices/reminders/hard", $data);
    }
}