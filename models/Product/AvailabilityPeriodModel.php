<?php

namespace App\User\Models\Product;

class AvailabilityPeriodModel implements \JsonSerializable
{
    private $id;
    private $id_brand;
    private $name;
    private $description;
    private $start_date;
    private $end_date;
    private $is_recurring;
    private $is_active;
    private $created_at;
    private ?array $photo;
    private array $products = [];

    /**
     * Konstruktor klasy ProductModel
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->start_date = $data['start_date'] ?? null;
        $this->end_date = $data['end_date'] ?? null;
        $this->is_recurring = $data['is_recurring'] ?? null;
        $this->is_active = $data['is_active'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->photo = isset($data['photo']) && is_array($data['photo']) ? $data['photo'] : null;
        $this->products = $data['products'] ?? [];
    }

    // Gettery

    public function getId()
    {
        return $this->id;
    }

    public function getIdBrand()
    {
        return $this->id_brand;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getStartDate()
    {
        return $this->start_date;
    }

    public function getEndDate()
    {
        return $this->end_date;
    }

    public function isRecurring()
    {
        return $this->is_recurring;
    }

    public function isActive()
    {
        return $this->is_active;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    public function getPhoto(): ?array
    {
        return $this->photo;
    }

    public function getProducts(): array
    {
        return $this->products;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_brand' => $this->id_brand,
            'name' => $this->name,
            'description' => $this->description,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'is_recurring' => $this->is_recurring,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'photo' => $this->photo,
            'products' => $this->products,
        ];
    }

    public static function fromArray($data)
    {
        $data['products'] = isset($data['products']) && is_array($data['products'])
            ? array_map(fn($product) => AvailableProductModel::fromArray($product), $data['products'])
            : [];

        return new self($data);
    }
}
