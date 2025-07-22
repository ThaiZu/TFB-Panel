<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;

class Email extends Controller
{
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function index()
    {
        $this->view("document/dashboard");
    }

    public function templates($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "invoice"){
            $template = $this->emailService->getInvoiceEmailTemplate();

            if(is_null($template)){
                $data['errors'] = ['get_data_error' => "TRANS:Nie udało się załadować danych"];
            }

            $data['template'] = $template;

        } else if($action == "reminder"){
            $data['soft_reminder_template'] = $this->emailService->getSoftReminderEmailTemplate();
            $data['hard_reminder_template'] = $this->emailService->getHardReminderEmailTemplate();

            if(is_null($data['soft_reminder_template'])){
                $data['errors'][] = ['get_soft_reminder_template_error' => "TRANS:Nie udało się załadować danych"];
            }
            if(is_null($data['hard_reminder_template'])){
                $data['errors'][] = ['get_hard_reminder_template_error' => "TRANS:Nie udało się załadować danych"];
            }

        } else {

        }

        $this->view("email/template", $data);
    }


    public function updateTemplate()
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->emailService->patch($data);

        header('Content-Type: application/json');
        echo json_encode($response['success']);
    }
}