<?php

namespace App\User\Services;

use App\User\Repositories\CostRepository;

class CostService
{
    private $costRepository;

    /**
     * @param CostRepository $costRepository
     */
    public function __construct(
        CostRepository $costRepository
    )
    {
        $this->costRepository = $costRepository;
    }

    public function getAll() {
        return $this->costRepository->getAll();
    }

}