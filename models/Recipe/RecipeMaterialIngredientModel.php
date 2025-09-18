<?php
namespace App\User\Models\Recipe;

use JsonSerializable;

/**
 * Informacje o sklepie
 */
class RecipeMaterialIngredientModel implements JsonSerializable{

    private $id;
    private $quantity;
    private $name;
    private $id_unit;
    private $unit_name;
    private $category_name;


    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->quantity = $data['quantity'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->category_name = $data['category_name'] ?? null;

    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'quantity' => $this->quantity,
            'name' => $this->name,
            'id_unit' => $this->id_unit,
            'unit_name' => $this->unit_name,
            'category_name' => $this->category_name

        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getQuantity() {
        return $this->quantity;
    }

    public function getName() {
        return $this->name;
    }

    public function getIdUnit() {
        return $this->id_unit;
    }

    public function getUnitName() {
        return $this->unit_name;
    }

    public function getCategoryName() {
        return $this->category_name;
    }


}