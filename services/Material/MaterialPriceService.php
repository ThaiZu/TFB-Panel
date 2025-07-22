<?php

namespace App\User\Services;

use App\User\Repositories\MaterialPriceRepository;

class MaterialPriceService
{
    private $materialPriceRepository;

    /**
     * @param MaterialPriceRepository $materialPriceRepository
     */
    public function __construct(\App\User\Repositories\MaterialPriceRepository $materialPriceRepository)
    {
        $this->materialPriceRepository = $materialPriceRepository;
    }

    public function recalcAvgPrice()
    {
        return $this->materialPriceRepository->recalcAvgPrice(\GlobalRegistry::get('user')->getIdShop());
    }
}