<?php

namespace App\User\Models\Benchmark\Analysis;

final class MyProductsKpiModel
{
    private int $tracked_products = 0;
    private int $covered_competitors = 0;
    private int $comparisons_count = 0;

    private ?string $last_observation_date = null; // 'YYYY-MM-DD'
    private ?int $freshness_days = null;

    private ?float $avg_gap_percent = null;

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->tracked_products     = (int)($row['tracked_products'] ?? 0);
        $m->covered_competitors  = (int)($row['covered_competitors'] ?? 0);
        $m->comparisons_count    = (int)($row['comparisons_count'] ?? 0);
        $m->last_observation_date= $row['last_observation_date'] ?? null;
        $m->freshness_days       = isset($row['freshness_days']) ? (int)$row['freshness_days'] : null;
        $m->avg_gap_percent      = isset($row['avg_gap_percent']) ? (float)$row['avg_gap_percent'] : null;
        return $m;
    }

    public function getTrackedProducts(): int { return $this->tracked_products; }
    public function getCoveredCompetitors(): int { return $this->covered_competitors; }
    public function getComparisonsCount(): int { return $this->comparisons_count; }
    public function getLastObservationDate(): ?string { return $this->last_observation_date; }
    public function getFreshnessDays(): ?int { return $this->freshness_days; }
    public function getAvgGapPercent(): ?float { return $this->avg_gap_percent; }
}
