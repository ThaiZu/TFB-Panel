<?php
namespace App\User\Models;


class PriceListItemModel implements \JsonSerializable
{
    private $id_material;
    private $material_name;
    private $supplier_sku;
    private $base_unit_price;
    private $package_size_in_base_unit;
    private $valid_from;
    private $valid_to;
    private $id_unit;
    private $unit_name;

    public function __construct(array $data)
    {
        $this->id_material                = $data['id_material']                ?? null;
        $this->material_name              = $data['material_name']              ?? null;
        $this->supplier_sku              = $data['supplier_sku']              ?? null;
        $this->base_unit_price            = $data['base_unit_price']            ?? null;
        $this->package_size_in_base_unit  = $data['package_size_in_base_unit']  ?? null;
        $this->valid_from                 = $data['valid_from']                 ?? null;
        $this->valid_to                   = $data['valid_to']                   ?? null;
        $this->id_unit                    = $data['id_unit']                    ?? null;
        $this->unit_name                  = $data['unit_name']                  ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_material'               => $this->id_material,
            'material_name'             => $this->material_name,
            'supplier_sku'             => $this->supplier_sku,
            'base_unit_price'           => $this->base_unit_price,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'valid_from'                => $this->valid_from,
            'valid_to'                  => $this->valid_to,
            'id_unit'                   => $this->id_unit,
            'unit_name'                 => $this->unit_name,
        ];
    }

    public function getIdMaterial()
    {
        return $this->id_material;
    }

    public function getMaterialName()
    {
        return $this->material_name;
    }

    public function getSupplierSKU()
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

    public function getValidFrom()
    {
        return $this->valid_from;
    }

    public function getValidTo()
    {
        return $this->valid_to;
    }

    public function getIdUnit()
    {
        return $this->id_unit;
    }

    public function getUnitName()
    {
        return $this->unit_name;
    }

    public function getLastInsertedPrice()
    {
        $price = $this->base_unit_price * $this->package_size_in_base_unit;
        return round($price, 2);
    }
}
