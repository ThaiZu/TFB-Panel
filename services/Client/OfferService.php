<?php

namespace App\User\Services;

use App\User\Repositories\EmailRepository;
use App\User\Repositories\OfferRepository;

class OfferService
{
    private $offerRepository;

    /**
     * @param OfferRepository $offerRepository
     */
    public function __construct(
        OfferRepository $offerRepository
    )
    {
        $this->offerRepository = $offerRepository;
    }

    public function getAll($includeProducts = false, $includeClient = false) {
        return $this->offerRepository->getAll(\GlobalRegistry::get('user')->getIdShop(), $includeProducts, $includeClient);
    }

    public function insert($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();

        if(isset($data['in_store_pickup']) && $data['in_store_pickup'] == 1){
            $data['delivery_street'] = null;
            $data['delivery_zip'] = null;
            $data['delivery_city'] = null;
            $data['delivery_cost'] = null;
        } else {
            $data['in_store_pickup'] = 0;
        }

        $data['realised'] = 0;
        if (!isset($data['active'])) $data['active'] = 0;
        $data['status'] = 0;

        return $this->offerRepository->insert($data);
    }

    public function patch($id, $data) {
        return $this->offerRepository->patch($id, $data);
    }

    public function delete($id) {
        return $this->offerRepository->delete($id);
    }

    public function getById($id, $includeProducts = false, $includeClient = false) {
        return $this->offerRepository->getById($id, $includeProducts, $includeClient);
    }

    public function getPDFData($id, ?string $language = null)
    {
        return $this->offerRepository->getPDFData($id, $language);
    }

    public function convertToOrder($id, $data)
    {
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->offerRepository->convertToOrder($id, $data);
    }


}