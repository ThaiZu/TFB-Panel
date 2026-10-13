<?php
namespace App\User\Models\Product;

/**
 * Model dla produktów
 */
class CategoryModel {
    private $id;
    private $id_brand;
    private $name;
    private $product_count;
    private $id_production_area;
    private $production_area_name;
    private $is_active;
    private $price_coefficient;


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->product_count = $data['product_count'] ?? null;
        $this->is_active = $data['is_active'] ?? null;
        $this->id_production_area = $data['id_production_area'] ?? null;
        $this->production_area_name = $data['production_area_name'] ?? null;
        // Kategorie utworzone przed wprowadzeniem współczynnika otrzymują
        // domyślną wartość, dopóki API nie zwróci jej z migracji.
        $this->price_coefficient = $data['price_coefficient'] ?? 2.15;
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

    public function getProductCount() {
        return $this->product_count;
    }

    public function getIsActive() {
        return $this->is_active;
    }

    public function getIdProductionArea() {
        return $this->id_production_area;
    }

    public function getProductionAreaName() {
        return $this->production_area_name;
    }

    public function getPriceCoefficient(): float {
        return (float) $this->price_coefficient;
    }
}
