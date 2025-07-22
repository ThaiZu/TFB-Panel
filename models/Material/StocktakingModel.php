<?php

namespace App\User\Models;

/**
 * Model dla produktów
 */
class StocktakingModel implements \JsonSerializable
{
    private $id;
    private $type;
    private $id_shop;
    private $id_employee;
    private $created_at;
    private $updated_at;


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_employee = $data['id_employee'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'id_shop' => $this->id_shop,
            'id_employee' => $this->id_employee,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    // Gettery

    public function getId()
    {
        return $this->id;
    }
    public function getType()
    {
        return $this->type;
    }
    public function getIdShop()
    {
        return $this->id_shop;
    }
    public function getIdEmployee()
    {
        return $this->id_employee;
    }
    public function getCreatedDate()
    {
        return $this->created_at;
    }


}
