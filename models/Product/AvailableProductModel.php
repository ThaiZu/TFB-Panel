<?php
namespace App\User\Models\Product;

class AvailableProductModel implements \JsonSerializable{

    private $id_category;
    private $category_name;
    private $id;
    private $name;
    private $available;

    public function __construct($data) {
        $this->id_category = $data['id_category'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->available = $data['available'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'available' => $this->available,
            'id_category' => $this->id_category,
            'category_name' => $this->category_name
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function isAvailable() {
        return $this->available;
    }

    public function getIdCategory() {
        return $this->id_category;
    }

    public function getCategoryName() {
        return $this->category_name;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
