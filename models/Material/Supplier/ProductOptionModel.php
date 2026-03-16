<?php
namespace App\User\Models\Material\Supplier;

/**
 * Model dla produktów
 */
class ProductOptionModel implements \JsonSerializable{
    private $catalog_position_id;
    private $id_material;
    private $material_name;
    private $supplier_sku;
    private $supplier_product_name;
    private $ppc;
    private $current_price_net;
    private $unit_name;

    public function __construct(array $data)
    {
        $this->catalog_position_id = $data['catalog_position_id'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->supplier_product_name = $data['supplier_product_name'] ?? null;
        $this->ppc = $data['ppc'] ?? null;
        $this->current_price_net = $data['current_price_net'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'catalog_position_id' => $this->catalog_position_id,
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'supplier_sku' => $this->supplier_sku,
            'supplier_product_name' => $this->supplier_product_name,
            'ppc' => $this->ppc,
            'current_price_net' => $this->current_price_net,
            'unit_name' => $this->unit_name,
        ];
    }

    public function getCatalogPositionId() { return $this->catalog_position_id; }
    public function getIdMaterial() { return $this->id_material; }
    public function getMaterialName() { return $this->material_name; }
    public function getSupplierSku() { return $this->supplier_sku; }
    public function getSupplierProductName() { return $this->supplier_product_name; }
    public function getPpc() { return $this->ppc; }
    public function getCurrentPriceNet() { return $this->current_price_net; }
    public function getUnitName() { return $this->unit_name; }
}
