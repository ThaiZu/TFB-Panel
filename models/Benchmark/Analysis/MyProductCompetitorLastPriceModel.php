<?php

namespace App\User\Models\Benchmark\Analysis;

final class MyProductCompetitorLastPriceModel
{
    private int $my_product_id;
    private int $competitor_id;

    private ?string $competitor_name = null;
    private ?string $last_seen = null;

    private ?float $competitor_price_used = null;
    private ?float $my_price = null;

    private ?float $gap_amount = null;
    private ?float $gap_percent = null;

    public static function fromArray(array $row): self
    {
        $m = new self();

        $m->my_product_id = (int)($row['my_product_id'] ?? 0);
        $m->competitor_id = (int)($row['competitor_id'] ?? 0);

        $m->competitor_name = $row['competitor_name'] ?? null;
        $m->last_seen = $row['last_seen'] ?? null;

        $m->competitor_price_used = isset($row['competitor_price_used']) ? (float)$row['competitor_price_used'] : null;
        $m->my_price = isset($row['my_price']) ? (float)$row['my_price'] : null;

        $m->gap_amount  = isset($row['gap_amount']) ? (float)$row['gap_amount'] : null;
        $m->gap_percent = isset($row['gap_percent']) ? (float)$row['gap_percent'] : null;

        return $m;
    }

    public function getMyProductId(): int { return $this->my_product_id; }
    public function getCompetitorId(): int { return $this->competitor_id; }
    public function getCompetitorName(): ?string { return $this->competitor_name; }
    public function getLastSeen(): ?string { return $this->last_seen; }

    public function getCompetitorPriceUsed(): ?float { return $this->competitor_price_used; }
    public function getMyPrice(): ?float { return $this->my_price; }

    public function getGapAmount(): ?float { return $this->gap_amount; }
    public function getGapPercent(): ?float { return $this->gap_percent; }
}
