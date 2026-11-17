<?php
namespace App\User\Models\Material;

class DeliveredOrderItemModel implements \JsonSerializable
{
    private ?string $pallet_id=null;
    public function getPalletId(): ?string { return $this->pallet_id; }
    private $id_material;
    private $id_order;
    private $material_name;
    private $supplier_sku;
    private $ordered_pack_qty;
    private $delivered_pack_qty;
    private $pack_diff_qty;
    private $pack_size_in_base_unit;
    private $id_unit;
    private $pack_price;
    private $unit_name;


    public function __construct($data)
    {
        $this->pallet_id=isset($data['pallet_id']) && (string)$data['pallet_id']!=='' ? (string)$data['pallet_id'] : null;
        $this->id_material = $data['id_material'] ?? null;
        $this->id_order = $data['id_order'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->ordered_pack_qty = $data['ordered_pack_qty'] ?? null;
        $this->delivered_pack_qty = $data['delivered_pack_qty'] ?? null;
        $this->pack_diff_qty = $data['pack_diff_qty'] ?? null;
        $this->pack_size_in_base_unit = $data['pack_size_in_base_unit'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->pack_price = $data['pack_price'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
    }

    public function getIdMaterial()
    {
        return $this->id_material;
    }

    public function getIdOrder()
    {
        return $this->id_order;
    }

    public function getMaterialName()
    {
        return $this->material_name;
    }

    public function getSupplierSku()
    {
        return $this->supplier_sku;
    }

    public function getOrderedPackQty()
    {
        return $this->ordered_pack_qty;
    }

    public function getDeliveredPackQty()
    {
        return $this->delivered_pack_qty;
    }

    public function getPackDiffQty()
    {
        return $this->pack_diff_qty;
    }

    public function getPackSizeInBaseUnit()
    {
        return $this->pack_size_in_base_unit;
    }

    public function getIdUnit()
    {
        return $this->id_unit;
    }

    public function getUnitName()
    {
        return $this->unit_name;
    }

    public function getPackPrice()
    {
        return $this->pack_price;
    }

    public function getTotalOrderedPriceNet()
    {
        return round($this->delivered_pack_qty * $this->pack_price,2);
    }

    public function getOrderedQuantityInBaseUnit()
    {
        return round($this->ordered_pack_qty * $this->pack_size_in_base_unit,2);
    }

    public function getDeliveredQuantityInBaseUnit()
    {
        return round($this->delivered_pack_qty * $this->pack_size_in_base_unit,2);
    }

    public function getDiffQuantityInBaseUnit()
    {
        return round($this->pack_diff_qty * $this->pack_size_in_base_unit,2);
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_material' => $this->id_material,
            'id_order' => $this->id_order,
            'material_name' => $this->material_name,
            'supplier_sku' => $this->supplier_sku,
            'ordered_pack_qty' => $this->ordered_pack_qty,
            'delivered_pack_qty' => $this->delivered_pack_qty,
            'pack_diff_qty' => $this->pack_diff_qty,
            'pack_size_in_base_unit' => $this->pack_size_in_base_unit,
            'id_unit' => $this->id_unit,
            'unit_name' => $this->unit_name,
            'pack_price' => $this->pack_price,
            'ordered_quantity_in_base_unit' => $this->getOrderedQuantityInBaseUnit(),
            'delivered_quantity_in_base_unit' => $this->getDeliveredQuantityInBaseUnit(),
            'diff_quantity_in_base_unit' => $this->getDiffQuantityInBaseUnit()
        ];
    }
}