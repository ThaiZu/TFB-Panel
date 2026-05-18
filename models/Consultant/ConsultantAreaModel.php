<?php
namespace App\User\Models\Consultant;

/**
 * Model reprezentujący obszar odpowiedzialności konsultanta.
 * Używany w kontekście routowania CRM cases — wyboru tematu interakcji.
 */
class ConsultantAreaModel implements \JsonSerializable
{
    public function __construct(
        private string $key,
        private string $label
    ) {}

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'key'   => $this->key,
            'label' => $this->label,
        ];
    }
}

