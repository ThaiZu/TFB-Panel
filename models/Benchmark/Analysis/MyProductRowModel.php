<?php

namespace App\User\Models\Benchmark\Analysis;

final class MyProductRowModel
{
    private int $my_product_id;

    private ?string $my_product_name = null;
    private ?float $my_price = null;

    private int $comparisons_count = 0;
    private int $competitors_count = 0;

    private ?float $competitor_min_price = null;
    private ?float $competitor_avg_price = null;
    private ?float $competitor_max_price = null;

    private int $promo_hits = 0;
    private ?string $last_seen = null; // 'YYYY-MM-DD'

    private ?float $gap_vs_min_amount = null;
    private ?float $gap_vs_min_percent = null;

    private bool $missing_product_row = false;
    private bool $missing_my_price_source = false;

    public static function fromArray(array $row): self
    {
        $m = new self();

        $m->my_product_id = (int)($row['my_product_id'] ?? 0);

        $m->my_product_name = $row['my_product_name'] ?? null;
        $m->my_price = isset($row['my_price']) ? (float)$row['my_price'] : null;

        $m->comparisons_count = (int)($row['comparisons_count'] ?? 0);
        $m->competitors_count = (int)($row['competitors_count'] ?? 0);

        $m->competitor_min_price = isset($row['competitor_min_price']) ? (float)$row['competitor_min_price'] : null;
        $m->competitor_avg_price = isset($row['competitor_avg_price']) ? (float)$row['competitor_avg_price'] : null;
        $m->competitor_max_price = isset($row['competitor_max_price']) ? (float)$row['competitor_max_price'] : null;

        $m->promo_hits = (int)($row['promo_hits'] ?? 0);
        $m->last_seen = $row['last_seen'] ?? null;

        $m->gap_vs_min_amount  = isset($row['gap_vs_min_amount']) ? (float)$row['gap_vs_min_amount'] : null;
        $m->gap_vs_min_percent = isset($row['gap_vs_min_percent']) ? (float)$row['gap_vs_min_percent'] : null;

        $m->missing_product_row = !empty($row['missing_product_row']);
        $m->missing_my_price_source = !empty($row['missing_my_price_source']);

        return $m;
    }

    public function getMyProductId(): int { return $this->my_product_id; }
    public function getMyProductName(): ?string { return $this->my_product_name; }
    public function getMyPrice(): ?float { return $this->my_price; }

    public function getComparisonsCount(): int { return $this->comparisons_count; }
    public function getCompetitorsCount(): int { return $this->competitors_count; }

    public function getCompetitorMinPrice(): ?float { return $this->competitor_min_price; }
    public function getCompetitorAvgPrice(): ?float { return $this->competitor_avg_price; }
    public function getCompetitorMaxPrice(): ?float { return $this->competitor_max_price; }

    public function getPromoHits(): int { return $this->promo_hits; }
    public function getLastSeen(): ?string { return $this->last_seen; }

    public function getGapVsMinAmount(): ?float { return $this->gap_vs_min_amount; }
    public function getGapVsMinPercent(): ?float { return $this->gap_vs_min_percent; }

    public function isMissingProductRow(): bool { return $this->missing_product_row; }
    public function isMissingMyPriceSource(): bool { return $this->missing_my_price_source; }
}
