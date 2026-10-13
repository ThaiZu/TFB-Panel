<?php

namespace App\User\Models\Sale;

class TransactionCorrectionStateModel implements \JsonSerializable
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

    public function transaction(): array
    {
        return $this->data['transaction'] ?? [];
    }

    public function flags(): array
    {
        return $this->data['flags'] ?? [];
    }

    public function items(): array
    {
        return $this->data['items'] ?? [];
    }

    public function corrections(): array
    {
        return $this->data['corrections'] ?? [];
    }
}
