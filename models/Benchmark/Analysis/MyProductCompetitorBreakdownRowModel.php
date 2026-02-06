<?php

namespace App\User\Models\Benchmark\Analysis;

class MyProductCompetitorBreakdownRowModel
{
    public function __construct(
        private int $myProductId,
        private int $competitorId,
        private string $competitorName,
        private ?string $lastSeen,                 // YYYY-MM-DD
        private ?float $competitorPriceUsed,       // decimal(10,2)
        private ?float $myPrice,                   // decimal(10,2)
        private ?float $gapAmount,                 // decimal(10,2)
        private ?float $gapPercent                 // decimal(10,2)
    ) {}

    // -------------------------
    // Factory
    // -------------------------
    public static function fromArray(array $row): self
    {
        return new self(
            self::toInt($row['my_product_id'] ?? 0),
            self::toInt($row['competitor_id'] ?? 0),
            (string)($row['competitor_name'] ?? ''),
            self::toStringOrNull($row['last_seen'] ?? null),
            self::toFloatOrNull($row['competitor_price_used'] ?? null),
            self::toFloatOrNull($row['my_price'] ?? null),
            self::toFloatOrNull($row['gap_amount'] ?? null),
            self::toFloatOrNull($row['gap_percent'] ?? null),
        );
    }

    // -------------------------
    // Getters
    // -------------------------
    public function getMyProductId(): int
    {
        return $this->myProductId;
    }

    public function getCompetitorId(): int
    {
        return $this->competitorId;
    }

    public function getCompetitorName(): string
    {
        return $this->competitorName;
    }

    public function getLastSeen(): ?string
    {
        return $this->lastSeen;
    }

    public function getCompetitorPriceUsed(): ?float
    {
        return $this->competitorPriceUsed;
    }

    public function getMyPrice(): ?float
    {
        return $this->myPrice;
    }

    public function getGapAmount(): ?float
    {
        return $this->gapAmount;
    }

    public function getGapPercent(): ?float
    {
        return $this->gapPercent;
    }

    // -------------------------
    // Helpers (type-safe parsing)
    // -------------------------
    private static function toInt(mixed $v, int $default = 0): int
    {
        if ($v === null || $v === '') return $default;
        if (is_int($v)) return $v;
        if (is_numeric($v)) return (int)$v;
        return $default;
    }

    private static function toFloatOrNull(mixed $v): ?float
    {
        if ($v === null || $v === '') return null;
        // MySQL decimals często przychodzą jako string
        if (is_float($v)) return $v;
        if (is_int($v)) return (float)$v;
        if (is_numeric($v)) return (float)$v;
        return null;
    }

    private static function toStringOrNull(mixed $v): ?string
    {
        if ($v === null) return null;
        $s = trim((string)$v);
        return $s === '' ? null : $s;
    }
}
