<?php

namespace App\User\Models\Material;

use JsonSerializable;

/**
 * Model dla produktów
 */
class PackOptionModel implements JsonSerializable
{
    private $material_id;
    private $package_size;
    private $source;

    public function __construct($data) {
        $this->material_id = $data['material_id'] ?? null;
        $this->package_size = $data['package_size'] ?? null;
        $this->source = $data['source'] ?? null;
    }

    public function jsonSerialize() : mixed {
        return get_object_vars($this);
    }


    public function getMaterialId() {
        return $this->material_id;
    }
    public function getPackageSize() {
        return $this->package_size;
    }
    public function getSource() {
        return $this->source;
    }
}