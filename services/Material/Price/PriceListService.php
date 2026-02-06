<?php
namespace App\User\Services\Material\Price;

use App\User\Repositories\Material\Price\PriceListRepository;

class PriceListService
{
    public function __construct(
        private PriceListRepository $priceListRepository
    )
    {}

    public function getPriceListPDF($idSupplier)
    {
        return $this->priceListRepository->getPriceListPDF(\GlobalRegistry::get('user')->getIdShop(), $idSupplier);
    }
}