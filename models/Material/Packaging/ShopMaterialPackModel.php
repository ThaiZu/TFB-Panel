<?php
namespace App\User\Models;

/**
 * Model opakowania materiału
 */
class ShopMaterialPackModel implements \JsonSerializable
{
    private MaterialPackModel $pack;
    private $package_size_in_base_unit;
    private $supplier_sku;
    private $pack_price_net;
    private $pack_price_gross;
    private $vat_rate;
    private $id_supplier;
    private $supplier_name;
    private $is_linked;
    private $editable_price_by_franchisee;

    public function __construct(MaterialPackModel $pack, array $data)
    {
        $this->pack = $pack;

        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->pack_price_net = $data['pack_price_net'] ?? null;
        $this->pack_price_gross = $data['pack_price_gross'] ?? null;
        $this->vat_rate = $data['vat_rate'] ?? null;
        $this->id_supplier = $data['id_supplier'] ?? null;
        $this->supplier_name = $data['supplier_name'] ?? null;
        $this->is_linked = $data['is_linked'] ?? null;
        $this->editable_price_by_franchisee = $data['editable_price_by_franchisee'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return array_merge(
            $this->pack->jsonSerialize(),
            [
                'package_size_in_base_unit' => $this->package_size_in_base_unit,
                'supplier_sku' => $this->supplier_sku,
                'pack_price_net' => $this->pack_price_net,
                'pack_price_gross' => $this->pack_price_gross,
                'vat_rate' => $this->vat_rate,
                'id_supplier' => $this->id_supplier,
                'supplier_name' => $this->supplier_name,
                'is_linked' => $this->is_linked,
                'editable_price_by_franchisee' => $this->editable_price_by_franchisee
            ]
        );
    }

    // Gettery

    public function getPackageSizeInBaseUnit() { return $this->package_size_in_base_unit; }
    public function getSupplierSku() { return $this->supplier_sku; }
    public function getPackPriceNet() { return $this->pack_price_net; }
    public function getPackPriceGross() { return $this->pack_price_gross; }
    public function getVatRate() { return $this->vat_rate; }
    public function getIdSupplier() { return $this->id_supplier; }
    public function getSupplierName() { return $this->supplier_name; }
    public function isLinked() { return $this->is_linked; }
    public function editablePriceByFranchise() { return $this->editable_price_by_franchisee; }

    public static function fromApiData(array $item): self
    {
        $pack = new MaterialPackModel($item);

        return new self($pack, $item);
    }
}
