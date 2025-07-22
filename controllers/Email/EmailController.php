<?php

namespace App\User\Controllers\Email;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;

class EmailController extends Controller
{
    private $emailService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->emailService = $serviceFactory->createEmailService();
    }

    public function email()
    {
        $this->view("email/email_app", []);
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