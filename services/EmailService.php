<?php
namespace App\User\Services;

use App\User\Repositories\EmailRepository;

class EmailService {
    private $emailRepository;


    public function __construct(EmailRepository $emailRepository) {
        $this->emailRepository = $emailRepository;
    }

    public function insert($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        return $this->emailRepository->insert($data);
    }

    public function initTemplate($id_email_type) {
        $data = [
            'id_shop' => \GlobalRegistry::get('user')->getIdShop(),
            'id_email_type' => $id_email_type,
            'subject_content' => "",
            'body_content' => ""
        ];

        return $this->emailRepository->insert($data);
    }

    public function getInvoiceEmailTemplate() {
        return $this->emailRepository->getEmailTemplateByType(\GlobalRegistry::get('user')->getIdShop(), 1);
    }

    public function getSoftReminderEmailTemplate() {
        return $this->emailRepository->getEmailTemplateByType(\GlobalRegistry::get('user')->getIdShop(), 2);
    }

    public function getHardReminderEmailTemplate() {
        return $this->emailRepository->getEmailTemplateByType(\GlobalRegistry::get('user')->getIdShop(), 3);
    }

    public function sendSoftReminder($idClient, $data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();

        return $this->emailRepository->sendSoftPaymentReminder($idClient, $data);
    }

    public function sendHardReminder($idClient, $data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();

        return $this->emailRepository->sendHardPaymentReminder($idClient, $data);
    }

    public function patch($data) {
        return $this->emailRepository->patch($data);
    }

    public function sendInvoice($id_invoice)
    {
        $data = [
            'id_shop' => \GlobalRegistry::get('user')->getIdShop(),
            'id_employee' => \GlobalRegistry::get('user')->getId()
        ];
        return $this->emailRepository->sendInvoice($id_invoice, $data);
    }

    public function sendOffer($id_invoice)
    {
        $data = [
            'id_shop' => \GlobalRegistry::get('user')->getIdShop(),
            'id_employee' => \GlobalRegistry::get('user')->getId()
        ];
        return $this->emailRepository->sendOffer($id_invoice, $data);
    }

    public function sendMaterialOrder($idOrder, $data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();

        return $this->emailRepository->sendMaterialOrder($idOrder, $data);
    }
}