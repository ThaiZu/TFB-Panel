<?php

namespace App\User\Controllers\Email;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;

class TemplateController extends Controller
{
    private $emailTemplateService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->emailTemplateService = $serviceFactory->createEmailTemplateService();
    }

    public function invoice()
    {
        $data['template'] = $this->emailTemplateService->getByType("invoice");

        $this->view("email/template/invoice", $data);
    }
    public function offer()
    {
        $data['template'] = $this->emailTemplateService->getByType("offer");

        $this->view("email/template/offer", $data);
    }
    public function materialOrder()
    {
        $data['template'] = $this->emailTemplateService->getByType("material_order");

        $this->view("email/template/material_order", $data);
    }
    public function softPaymentReminder()
    {
        $data['template'] = $this->emailTemplateService->getByType("soft_payment_reminder");

        $this->view("email/template/soft_reminder", $data);
    }
    public function hardPaymentReminder()
    {
        $data['template'] = $this->emailTemplateService->getByType("hard_payment_reminder");

        $this->view("email/template/hard_reminder", $data);
    }

    public function updateTemplate($idTemplate)
    {
        $request = Request::createFromGlobals();
        $data = $this->getJson($request);

        $response = $this->emailTemplateService->patch($idTemplate, $data);
        return $this->json($response, $response['code']);
    }

}