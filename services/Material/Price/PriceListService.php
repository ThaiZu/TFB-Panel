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

    public function getPriceListSchedule($idSupplier): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->priceListRepository->getPriceListSchedule($idShop, $idSupplier);
    }

    public function getBatchDetails($batchId): array
    {
        return $this->priceListRepository->getBatchDetails($batchId);
    }

    public function confirmBatchRead($idNotification): bool
    {
        $user   = \GlobalRegistry::get('user');
        return $this->priceListRepository->confirmBatchRead(
            $idNotification,
            $user->getIdShop(),
            $user->getId()
        );
    }
}