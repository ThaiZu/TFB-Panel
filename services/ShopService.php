<?php
namespace App\User\Services;



use App\User\Repositories\ShopRepository;

class ShopService {

    public function __construct(
        private ShopRepository $shopRepository
    ) {}

    public function getWorkstations()
    {
        return $this->shopRepository->getWorkstations();
    }

    public function getCurrent()
    {
        return $this->shopRepository->getById(
            \GlobalRegistry::get('user')->getIdShop(),
            ['peppol_identifiers', 'employees']
        );
    }

}