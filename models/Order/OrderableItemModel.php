<?php
namespace App\User\Models;


class OrderableItemModel implements \JsonSerializable
{
    private $id_category;
    private $category_name;
    private $id_material;
    private $material_name;
    private $supplier_sku;
    private $base_unit_price;
    private $package_size_in_base_unit;
    private $id_unit;
    private $unit_name;
    private $unit_conversion_factor;
    private $last_week_usage;
    private $stock_minimum;
    private $in_stock;
    private $proposition;

    public function __construct(array $data)
    {
        $this->id_category               = $data['id_category']               ?? null;
        $this->category_name             = $data['category_name']             ?? null;
        $this->id_material               = $data['id_material']               ?? null;
        $this->material_name             = $data['material_name']             ?? null;
        $this->supplier_sku              = $data['supplier_sku']              ?? null;
        $this->base_unit_price           = $data['base_unit_price']           ?? null;
        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->id_unit                   = $data['id_unit']                   ?? null;
        $this->unit_name                 = $data['unit_name']                 ?? null;
        $this->unit_conversion_factor    = $data['unit_conversion_factor']                 ?? null;
        $this->last_week_usage           = $data['last_week_usage']           ?? null;
        $this->stock_minimum             = $data['stock_minimum']             ?? null;
        $this->in_stock                  = $data['in_stock']                  ?? null;
        $this->proposition               = $data['proposition']               ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_category'               => $this->id_category,
            'category_name'             => $this->category_name,
            'id_material'               => $this->id_material,
            'material_name'             => $this->material_name,
            'supplier_sku'              => $this->supplier_sku,
            'base_unit_price'           => $this->base_unit_price,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'id_unit'                   => $this->id_unit,
            'unit_name'                 => $this->unit_name,
            'unit_conversion_factor'    => $this->unit_conversion_factor,
            'last_week_usage'           => $this->last_week_usage,
            'stock_minimum'             => $this->stock_minimum,
            'in_stock'                  => $this->in_stock,
            'proposition'               => $this->proposition,
        ];
    }

    public function getIdCategory()
    {
        return $this->id_category;
    }

    public function getCategoryName()
    {
        return $this->category_name;
    }

    public function getIdMaterial()
    {
        return $this->id_material;
    }

    public function getMaterialName()
    {
        return $this->material_name;
    }

    public function getSupplierSku()
    {
        return $this->supplier_sku;
    }

    public function getBaseUnitPrice()
    {
        return $this->base_unit_price;
    }

    public function getPackageSizeInBaseUnit()
    {
        return $this->package_size_in_base_unit;
    }

    public function getIdUnit()
    {
        return $this->id_unit;
    }

    public function getUnitConversionFactor()
    {
        return $this->unit_conversion_factor;
    }

    public function getUnitName()
    {
        return $this->unit_name;
    }

    public function getLastWeekUsage()
    {
        return $this->last_week_usage;
    }

    public function getStockMinimum()
    {
        return $this->stock_minimum;
    }

    public function getInStock()
    {
        return $this->in_stock;
    }

    public function getProposition()
    {
        return $this->proposition;
    }
}