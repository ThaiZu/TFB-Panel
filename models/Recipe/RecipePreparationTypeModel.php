<?php

namespace App\User\Models\Recipe;

use JsonSerializable;

/**
 * Model dla produktów
 */
class RecipePreparationTypeModel implements JsonSerializable
{
    private $id_brand;
    private $id;
    private $name;
    private $duration_second;

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data)
    {
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->duration_second = $data['duration_second'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'name' => $this->name,
            'duration_second' => $this->duration_second
        ];
    }

    // Gettery

    public function getIdBrand()
    {
        return $this->id_brand;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getDurationSecond()
    {
        return $this->duration_second;
    }

}
