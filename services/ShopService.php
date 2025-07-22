<?php
namespace App\User\Services;



use App\User\Repositories\ShopRepository;

class ShopService {
    private $shopRepository;


    public function __construct(ShopRepository $shopRepository) {
        $this->shopRepository = $shopRepository;
    }

    public function getWorkstations()
    {
        return $this->shopRepository->getWorkstations();
    }

}