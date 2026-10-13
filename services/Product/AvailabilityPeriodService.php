<?php
namespace App\User\Services;

use App\User\Repositories\Product\AvailabilityPeriodRepository;

class AvailabilityPeriodService
{
    private AvailabilityPeriodRepository $availabilityPeriodRepository;


    public function __construct(
        AvailabilityPeriodRepository $availabilityPeriodRepository
    ) {
        $this->availabilityPeriodRepository = $availabilityPeriodRepository;
    }

    public function getAll()
    {
         return $this->availabilityPeriodRepository->getAll();
    }

    public function getById($id)
    {
        return $this->availabilityPeriodRepository->getById($id, true);
    }

    public function generateDocumentForProductsByPeriod($id)
    {
        return $this->availabilityPeriodRepository->generateDocumentForProductsByPeriodForShop(\GlobalRegistry::get('user')->getIdShop(), $id);
    }

    public function generateBulkDocumentForProductsByPeriod($data)
    {
        return $this->availabilityPeriodRepository->generateBulkDocumentForProductsByPeriodForShop(\GlobalRegistry::get('user')->getIdShop(), $data);
    }
}
