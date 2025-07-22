<?php
namespace App\User\Models;

/**
 * Model dla użytkowników systemu franczyzowego
 */
class EmployeeRoleModel implements \JsonSerializable{
    private $id;
    private $id_brand;
    private $description;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->description = $data['description'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_brand' => $this->id_brand,
            'description' => $this->description,
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getName() {
        return $this->description;
    }

}