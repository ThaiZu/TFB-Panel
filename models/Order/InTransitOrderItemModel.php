<?php
namespace App\User\Models\Material;

class InTransitOrderItemModel
{
    private ?string $pallet_id=null;
    public function getPalletId(): ?string { return $this->pallet_id; }
    private ?string $line_key=null;
    public function getLineKey(): ?string { return $this->line_key; }
    private $id_material;
    private $material_name;
    private $supplier_sku;
    private $pack_size_in_base_unit;
    private $unit_name;
    private $pack_price_net;
    private $ordered_qty;
    private $in_transit_qty;
    private $id_unit;

    public function __construct($data)
    {
        $this->pallet_id=isset($data['pallet_id']) && (string)$data['pallet_id']!=='' ? (string)$data['pallet_id'] : null;
        $this->line_key=isset($data['line_key'])?(string)$data['line_key']:null;
        $this->id_material = $data['id_material'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->pack_size_in_base_unit = $data['pack_size_in_base_unit'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->pack_price_net = $data['pack_price_net'] ?? null;
        $this->ordered_qty = $data['ordered_qty'] ?? null;
        $this->in_transit_qty = $data['in_transit_qty'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;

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

    public function getPackSizeInBaseUnit()
    {
        return $this->pack_size_in_base_unit;
    }

    public function getUnitName()
    {
        return $this->unit_name;
    }

    public function getPackPriceNet()
    {
        return number_format($this->pack_price_net, 2, '.','');
    }

    public function getOrderedQty()
    {
        return $this->ordered_qty;
    }

    public function getInTransitQty()
    {
        return $this->in_transit_qty;
    }

    public function getIdUnit()
    {
        return $this->id_unit;
    }

    public function getTotalOrderedSize($decimals = 0)
    {
        if($this->pack_size_in_base_unit > 0){
            return number_format($this->in_transit_qty * $this->pack_size_in_base_unit, $decimals, '.', '');
        }
        return 0;
    }

    public function getTotalOrderedPriceNet()
    {
        return number_format(round($this->in_transit_qty * $this->pack_price_net,2), 2);
    }

    public function getBaseUnitPriceNet($decimals = 4)
    {
        if($this->pack_size_in_base_unit > 0){
            return number_format($this->pack_price_net / $this->pack_size_in_base_unit, $decimals, '.', '');
        }
        return 0;
    }
}