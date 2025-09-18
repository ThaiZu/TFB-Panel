<?php
namespace App\User\Models\Product\Competence;


class CompetenceModel {
    private $id;
    private $id_brand;
    private $name;
    private $description;


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
    }


    public function getId() {
        return $this->id;
    }

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getName() {
        return $this->name;
    }

    public function getDescription() {
        return $this->description;
    }


}
