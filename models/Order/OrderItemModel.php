<?php

namespace App\User\Models\Material;


class OrderItemModel implements \JsonSerializable
{
    private $id;
    private $id_order;
    private $id_material;
    private $supplier_sku;
    private $material_name;
    private $pack_quantity;
    private $pack_size_in_base_unit;
    private $id_unit;
    private $pack_price_net;
    private $unit_name;


    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_order = $data['id_order'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->pack_quantity = $data['pack_quantity'] ?? null;
        $this->pack_size_in_base_unit = $data['pack_size_in_base_unit'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->pack_price_net = $data['pack_price_net'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_order' => $this->id_order,
            'id_material' => $this->id_material,
            'supplier_sku' => $this->supplier_sku,
            'material_name' => $this->material_name,
            'pack_quantity' => $this->pack_quantity,
            'pack_size_in_base_unit' => $this->pack_size_in_base_unit,
            'id_unit' => $this->id_unit,
            'pack_price_net' => $this->pack_price_net,
            'unit_name' => $this->unit_name
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getIdOrder()
    {
        return $this->id_order;
    }

    public function getIdMaterial()
    {
        return $this->id_material;
    }

    public function getSupplierSku()
    {
        return $this->supplier_sku;
    }

    public function getMaterialName()
    {
        return $this->material_name;
    }

    public function getPackQuantity()
    {
        return $this->pack_quantity;
    }

    public function getPackSizeInBaseUnit()
    {
        return $this->pack_size_in_base_unit;
    }

    public function getIdUnit()
    {
        return $this->id_unit;
    }

    public function getPackPriceNet($decimals = 2)
    {
        return number_format($this->pack_price_net, $decimals, '.', '');
    }

    public function getTotalOrderedSize($decimals = 0)
    {
        if($this->pack_size_in_base_unit > 0){
            return number_format($this->pack_quantity * $this->pack_size_in_base_unit, $decimals, '.', '');
        }
        return 0;
    }

    public function getBaseUnitPriceNet($decimals = 4)
    {
        if($this->pack_size_in_base_unit > 0){
            return number_format($this->pack_price_net / $this->pack_size_in_base_unit, $decimals, '.', '');
        }
        return 0;
    }

    public function getTotalOrderedPriceNet()
    {
        return number_format(round($this->pack_quantity * $this->pack_price_net,2), 2);
    }

    public function getUnitName()
    {
        return $this->unit_name;
    }
}