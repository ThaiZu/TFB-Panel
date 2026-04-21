<?php
namespace App\User\Services;

use App\User\Repositories\ShopInsightRepository;

class ShopInsightService
{
    public function __construct(
        private ShopInsightRepository $repo
    ) {}

    /**
     * Pobiera dane benchmarku. Zwraca null jeśli danych jest za mało.
     */
    public function getInsight(int $shopId, int $year, int $month): ?array
    {
        return $this->repo->getInsight($shopId, $year, $month);
    }
}

