<?php
namespace App\User\Models;

/**
 * Model dla produktów w zamówieniach klientów
 */
class MaterialInventoryModel implements \JsonSerializable {
    private $id_material;
    private $material_name;
    private $id_category;
    private $category_name;
    private $id_shop;
    private $current_quantity;
    private $minimum_quantity_per_day;
    private $id_unit;
    private $unit_name;
    private $last_modified;

    /**
     * Konstruktor klasy ClientOrderProductModel
     *
     * @param array $data Tablica danych produktu w zamówieniu klienta
     */
    public function __construct(array $data) {
        $this->id_material = $data['id_material'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->current_quantity = $data['current_quantity'] ?? null;
        $this->minimum_quantity_per_day = $data['minimum_quantity_per_day'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->last_modified = $data['last_modified'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'id_category' => $this->id_category,
            'category_name' => $this->category_name,
            'id_shop' => $this->id_shop,
            'current_quantity' => $this->current_quantity,
            'minimum_quantity_per_day' => $this->minimum_quantity_per_day,
            'id_unit' => $this->id_unit,
            'unit_name' => $this->unit_name,
            'last_modified' => $this->last_modified
        ];
    }

    // Gettery

    public function getIdMaterial() {
        return $this->id_material;
    }

    public function getMaterialName() {
        return $this->material_name;
    }

    public function getIdCategory() {
        return $this->id_category;
    }

    public function getCategoryName() {
        return $this->category_name;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getCurrentQuantity() {
        if($this->id_unit == 5){
            // Jeśli są części dziesiętne, zaokrąglij do 2 miejsc, w przeciwnym razie do całości
            if (fmod($this->current_quantity, 1) != 0.0) {
                return round($this->current_quantity, 2);
            }
            return round($this->current_quantity);
        }
        return round($this->current_quantity);
    }

    public function getMinimumQuantityPerDay() {
        if($this->id_unit == 5){
            // Jeśli są części dziesiętne, zaokrąglij do 2 miejsc, w przeciwnym razie do całości
            if (fmod($this->minimum_quantity_per_day, 1) != 0.0) {
                return round($this->minimum_quantity_per_day, 2);
            }
            return round($this->minimum_quantity_per_day);
        }
        return round($this->minimum_quantity_per_day);
    }

    public function getIdUnit() {
        return $this->id_unit;
    }

    public function getUnitName() {
        return $this->unit_name;
    }

    public function getLastModified() {
        return $this->last_modified;
    }
}
