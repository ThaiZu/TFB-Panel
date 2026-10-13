<?php

namespace App\User\Models\Sale;

class SalesCorrectionDetailsModel implements \JsonSerializable
{
    public function __construct(private array $data)
    {
    }

    public function jsonSerialize(): array
    {
        return $this->data;
    }

    public function all(): array
    {
        return $this->data;
    }

    public function header(): array
    {
        return $this->data['header'] ?? [];
    }

    public function originalSale(): array
    {
        return $this->data['original_sale_snapshot'] ?? [];
    }

    public function payment(): array
    {
        return $this->data['payment_snapshot'] ?? [];
    }

    public function items(): array
    {
        return $this->data['items'] ?? [];
    }

    public function totals(): array
    {
        return $this->data['totals'] ?? [];
    }

    public function events(): array
    {
        return $this->data['events'] ?? [];
    }
}
