<?php
namespace App\User\Models;

/**
 * Model opakowania materiału
 */
class MaterialPackModel implements \JsonSerializable
{
    private $id;
    private $id_material;
    private $id_unit;
    private $description;
    private $identifier_type;
    private $identifier_value;
    private $identifier_regex;
    private $is_default;
    private $package_size_in_base_unit;
    private $unit_name;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->identifier_type = $data['identifier_type'] ?? null;
        $this->identifier_value = $data['identifier_value'] ?? null;
        $this->identifier_regex = $data['identifier_regex'] ?? null;
        $this->is_default = $data['is_default'] ?? null;
        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_material' => $this->id_material,
            'id_unit' => $this->id_unit,
            'description' => $this->description,
            'identifier_type' => $this->identifier_type,
            'identifier_value' => $this->identifier_value,
            'identifier_regex' => $this->identifier_regex,
            'is_default' => $this->is_default,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'unit_name' => $this->unit_name
        ];
    }

    // Gettery

    public function getId() { return $this->id; }
    public function getIdMaterial() { return $this->id_material; }
    public function getIdUnit() { return $this->id_unit; }
    public function getDescription() { return $this->description; }
    public function getIdentifierType() { return $this->identifier_type; }
    public function getIdentifierValue() { return $this->identifier_value; }
    public function getIdentifierRegex() { return $this->identifier_regex; }
    public function getIsDefault() { return $this->is_default; }
    public function getPackageSizeInBaseUnit() { return $this->package_size_in_base_unit; }
    public function getUnitName() { return $this->unit_name; }

}
