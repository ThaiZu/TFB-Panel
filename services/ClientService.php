<?php

namespace App\User\Services;

use App\User\Repositories\ClientRepository;

class ClientService
{
    private $clientRepository;

    /**
     * @param ClientRepository $clientRepository
     */
    public function __construct(
        ClientRepository $clientRepository
    )
    {
        $this->clientRepository = $clientRepository;
    }

    public function getB2CClients() {
        return $this->clientRepository->getB2C(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getB2BClients() {
        return $this->clientRepository->getB2B(\GlobalRegistry::get('user')->getIdShop());
    }

    public function insertB2B($data) {
        $data['id_main_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['is_b2b'] = 1;
        $data['name'] = null;
        $data['surname'] = null;
        if(!isset($data['can_deferral'])) $data['can_deferral'] = 0;

        return $this->clientRepository->insert($data);
    }

    public function insertB2C($data) {
        $data['id_main_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['is_b2b'] = 0;
        $data['company_name'] = null;
        $data['tax_number'] = null;
        $data['can_deferral'] = 0;
        $data['payment_terms'] = 0;

        return $this->clientRepository->insert($data);
    }

    public function patch($data) {
        return $this->clientRepository->patch($data);
    }

    public function delete($id_client) {
        return $this->clientRepository->delete($id_client);
    }

    public function getById($id_client) {
        return $this->clientRepository->getById($id_client);
    }

    public function getClientByVatId($tax_number) {
        return $this->clientRepository->getClientByVatId($tax_number);
    }


}