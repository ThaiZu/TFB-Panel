<?php
namespace App\User\Models;

class StocktakingItemModel implements \JsonSerializable
{
    private $id;
    private $id_stocktaking;
    private $id_package;
    private $id_material;
    private $material_name;
    private $package_size_in_base_unit;
    private $id_unit;
    private $pack_quantity;
    private $total_quantity_in_base_unit;
    private $raw_code;
    private $pack_price_net;
    private $currency;
    private $vat_rate;
    private $created_at;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_stocktaking = $data['id_stocktaking'] ?? null;
        $this->id_package = $data['id_package'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->pack_quantity = $data['pack_quantity'] ?? null;
        $this->total_quantity_in_base_unit = $data['total_quantity_in_base_unit'] ?? null;
        $this->raw_code = $data['raw_code'] ?? null;
        $this->pack_price_net = $data['pack_price_net'] ?? null;
        $this->currency = $data['currency'] ?? null;
        $this->vat_rate = $data['vat_rate'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_stocktaking' => $this->id_stocktaking,
            'id_package' => $this->id_package,
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'id_unit' => $this->id_unit,
            'pack_quantity' => $this->pack_quantity,
            'total_quantity_in_base_unit' => $this->total_quantity_in_base_unit,
            'raw_code' => $this->raw_code,
            'pack_price_net' => $this->pack_price_net,
            'currency' => $this->currency,
            'vat_rate' => $this->vat_rate,
            'created_at' => $this->created_at,
        ];
    }

    // Gettery
    public function getId() { return $this->id; }
    public function getIdStocktaking() { return $this->id_stocktaking; }
    public function getIdPackage() { return $this->id_package; }
    public function getIdMaterial() { return $this->id_material; }
    public function getMaterialName() { return $this->material_name; }
    public function getPackageSizeInBaseUnit() { return $this->package_size_in_base_unit; }
    public function getIdUnit() { return $this->id_unit; }
    public function getPackQuantity() { return $this->pack_quantity; }
    public function getTotalQuantityInBaseUnit() { return $this->total_quantity_in_base_unit; }
    public function getRawCode() { return $this->raw_code; }
    public function getPackPriceNet() { return $this->pack_price_net; }
    public function getCurrency() { return $this->currency; }
    public function getVatRate() { return $this->vat_rate; }
    public function getCreatedAt() { return $this->created_at; }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}