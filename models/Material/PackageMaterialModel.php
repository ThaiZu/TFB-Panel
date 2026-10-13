<?php
namespace App\User\Models;

use JsonSerializable;

/**
 * Model dla produktów
 */
class PackageMaterialModel implements JsonSerializable{
    private array $costDetails;
    public function getLineCostNet(): ?float { return $this->costDetails['cost_net'] ?? null; }
    public function getPriceSource(): string { return $this->costDetails['price_source'] ?? 'MISSING'; }
    private $id_brand;
    private $id;
    private $supplier_product_code;
    private $name;
    private $id_suggested_supplier;
    private $id_category;
    private $package_size_in_base_unit;
    private $id_unit;
    private $id_type_of_supplier;
    private $base_unit_price_net;
    private $base_unit_price_gross;
    private $suggested_purchase_price_brut;
    private $tax_val_perc;
    private $unit_name;
    private $category_name;
    private $is_part_of_package;
    private $quantity;


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->costDetails=$data;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->supplier_product_code = $data['supplier_product_code'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->id_suggested_supplier = $data['id_suggested_supplier'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->id_type_of_supplier = $data['id_type_of_supplier'] ?? null;
        $this->base_unit_price_net = $data['base_unit_price_net'] ?? null;
        $this->base_unit_price_gross = $data['base_unit_price_gross'] ?? null;
        $this->tax_val_perc = $data['tax_val_perc'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->suggested_purchase_price_brut = $data['suggested_purchase_price_brut'] ?? null;
        $this->is_part_of_package = (int)(($data['material_type'] ?? 'RAW') === 'PACKAGING');
        $this->quantity = $data['quantity'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'supplier_product_code' => $this->supplier_product_code,
            'name' => $this->name,
            'id_suggested_supplier' => $this->id_suggested_supplier,
            'id_category' => $this->id_category,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'id_unit' => $this->id_unit,
            'id_type_of_supplier' => $this->id_type_of_supplier,
            'base_unit_price_net' => $this->base_unit_price_net,
            'base_unit_price_gross' => $this->base_unit_price_gross,
            'tax_val_perc' => $this->tax_val_perc,
            'unit_name' => $this->unit_name,
            'category_name' => $this->category_name,
            'is_part_of_package' => $this->is_part_of_package,
            'quantity' => $this->quantity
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

    public function getIdCategory() {
        return $this->id_category;
    }

    public function getPackageSizeInBaseUnit() {
        return $this->package_size_in_base_unit;
    }

    public function getIdUnit() {
        return $this->id_unit;
    }

    public function getIdTypeOfSupplier() {
        return $this->id_type_of_supplier;
    }

    public function getBaseUnitPriceNet() {
        return number_format($this->base_unit_price_net, 3, '.', '');
    }


    public function getBaseUnitPriceGross() {
        return $this->base_unit_price_gross;
    }

    public function getTaxValPerc() {
        return $this->tax_val_perc;
    }

    public function getUnitName() {
        return $this->unit_name;
    }

    public function getCategoryName()
    {
        return $this->category_name;
    }

    public function getIsPartOfPackage() {
        return $this->is_part_of_package;
    }

    public function getQuantity()
    {
        return $this->quantity;
    }

    public function getApproximatePrice()
    {
        return number_format($this->quantity * $this->suggested_base_unit_price_brut, 2, '.', '');
    }
}
