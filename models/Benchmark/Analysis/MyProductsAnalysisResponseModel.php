<?php

namespace App\User\Models\Benchmark\Analysis;

final class MyProductsAnalysisResponseModel
{
    private MyProductsKpiModel $kpi;

    /** @var MyProductRowModel[] */
    private array $products = [];

    private array $competitor_breakdown = [];

    public function __construct(MyProductsKpiModel $kpi, array $products, array $competitorBreakdown = [])
    {
        $this->kpi = $kpi;
        $this->products = $products;
        $this->competitor_breakdown = $competitorBreakdown;
    }

    public function getKpi(): MyProductsKpiModel { return $this->kpi; }

    /** @return MyProductRowModel[] */
    public function getProducts(): array { return $this->products; }

    public function getCompetitorBreakdown(): array { return $this->competitor_breakdown; }
}
