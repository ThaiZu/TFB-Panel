<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class MaterialPurchaseCostModel implements \JsonSerializable{
    private $id_brand;
    private $id;
    private $supplier_product_code;
    private $name;
    private $id_suggested_supplier;


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->supplier_product_code = $data['supplier_product_code'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'supplier_product_code' => $this->supplier_product_code,
            'name' => $this->name
        ];
    }

    // Gettery

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getId() {
        return $this->id;
    }

    public function getSupplierProductCode() {
        return $this->supplier_product_code;
    }

    public function getName() {
        return $this->name;
    }

    public function getIdSuggestedSupplier() {
        return $this->id_suggested_supplier;
    }

    public function getSuggestedPackPriceBrut() {
        return number_format($this->package_size_in_base_unit*$this->suggested_base_unit_price_brut, 2, '.', '');
    }

    public function getIdCategory() {
        return $this->id_category;
    }

}
