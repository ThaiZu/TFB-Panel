<?php
namespace App\User\Services;

use App\User\Repositories\ShopMetricTargetRepository;

class ShopMetricTargetService
{
    public function __construct(
        private ShopMetricTargetRepository $repo
    ) {}

    /**
     * Pobiera targety dla sklepu i okresu.
     * Zwraca tablicę gotową do przekazania do widoku / JS.
     */
    public function getTargets(int $shopId, int $year, int $month): array
    {
        return $this->repo->getTargets($shopId, $year, $month);
    }

    /**
     * Pobiera targety dla całego roku (wszystkie miesiące).
     * Zwraca: { 1: {metrics...}, ..., 12: {...} }
     */
    public function getYearlyTargets(int $shopId, int $year): array
    {
        return $this->repo->getYearlyTargets($shopId, $year);
    }

    /**
     * Pobiera ewaluację target vs realizacja dla sklepu i miesiąca.
     * Zwraca tablicę indeksowaną metric_key z polami: target, source, realized, level, trend.
     */
    public function getEvaluation(int $shopId, int $year, int $month): array
    {
        return $this->repo->getEvaluation($shopId, $year, $month);
    }

    /**
     * Pobiera miesięczne dane B2B (porównanie YoY) dla sklepu i roku.
     */
    public function getB2BYearly(int $shopId, int $year): array
    {
        return $this->repo->getB2BYearly($shopId, $year);
    }
}

