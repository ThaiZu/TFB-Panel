<?php
namespace App\User\Models;

class MaterialPackExtendedModel implements \JsonSerializable
{
    private $id;
    private $id_material;
    private $country_code;
    private $added_by_id_shop;
    private $identifier_type;
    private $identifier_value;
    private $identifier_regex;
    private $package_size_in_base_unit;
    private $id_unit;
    private $description;
    private $soft_delete;
    private $unit_name;
    private $pack_price_net;
    private $vat_rate;
    private $suggested_pack_price_gross;
    private $supplier_sku;
    private $id_supplier;
    private $supplier_name;
    private $editable_price_by_franchisee;
    private $lead_time_hours;
    private $is_default_pack;
    private $base_unit_price_net;
    private $base_unit_price_gross;

    private ?MaterialSupplierModel $supplier = null;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->country_code = $data['country_code'] ?? null;
        $this->added_by_id_shop = $data['added_by_id_shop'] ?? null;
        $this->identifier_type = $data['identifier_type'] ?? null;
        $this->identifier_value = $data['identifier_value'] ?? null;
        $this->identifier_regex = $data['identifier_regex'] ?? null;
        $this->package_size_in_base_unit = $data['package_size_in_base_unit'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->soft_delete = $data['soft_delete'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->pack_price_net = $data['pack_price_net'] ?? null;
        $this->vat_rate = $data['vat_rate'] ?? null;
        $this->suggested_pack_price_gross = $data['suggested_pack_price_gross'] ?? null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->id_supplier = $data['id_supplier'] ?? null;
        $this->supplier_name = $data['supplier_name'] ?? null;
        $this->editable_price_by_franchisee = $data['editable_price_by_franchisee'] ?? null;
        $this->lead_time_hours = $data['lead_time_hours'] ?? null;
        $this->is_default_pack = $data['is_default_pack'] ?? null;
        $this->base_unit_price_net = $data['base_unit_price_net'] ?? null;
        $this->base_unit_price_gross = $data['base_unit_price_gross'] ?? null;
        $this->supplier = $data['supplier'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_material' => $this->id_material,
            'country_code' => $this->country_code,
            'added_by_id_shop' => $this->added_by_id_shop,
            'identifier_type' => $this->identifier_type,
            'identifier_value' => $this->identifier_value,
            'identifier_regex' => $this->identifier_regex,
            'package_size_in_base_unit' => $this->package_size_in_base_unit,
            'id_unit' => $this->id_unit,
            'description' => $this->description,
            'soft_delete' => $this->soft_delete,
            'unit_name' => $this->unit_name,
            'pack_price_net' => $this->pack_price_net,
            'vat_rate' => $this->vat_rate,
            'suggested_pack_price_gross' => $this->suggested_pack_price_gross,
            'supplier_sku' => $this->supplier_sku,
            'id_supplier' => $this->id_supplier,
            'supplier_name' => $this->supplier_name,
            'editable_price_by_franchisee' => $this->editable_price_by_franchisee,
            'lead_time_hours' => $this->lead_time_hours,
            'is_default_pack' => $this->is_default_pack,
            'base_unit_price_net' => $this->base_unit_price_net,
            'base_unit_price_gross' => $this->base_unit_price_gross,
            'supplier' => $this->supplier
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdMaterial(): ?int
    {
        return $this->id_material;
    }

    public function getCountryCode(): ?string
    {
        return $this->country_code;
    }

    public function getAddedByIdShop(): ?int
    {
        return $this->added_by_id_shop;
    }

    public function getIdentifierType(): ?string
    {
        return $this->identifier_type;
    }

    public function getIdentifierValue(): ?string
    {
        return $this->identifier_value;
    }

    public function getIdentifierRegex(): ?string
    {
        return $this->identifier_regex;
    }

    public function getPackageSizeInBaseUnit(): ?float
    {
        return $this->package_size_in_base_unit;
    }

    public function getIdUnit(): ?int
    {
        return $this->id_unit;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isSoftDelete(): ?bool
    {
        return $this->soft_delete;
    }

    public function getUnitName(): ?string
    {
        return $this->unit_name;
    }

    public function getPackPriceNet(): ?float
    {
        return $this->pack_price_net;
    }

    public function getVatRate(): ?float
    {
        return $this->vat_rate;
    }

    public function getSuggestedPackPriceGross(): ?float
    {
        return $this->suggested_pack_price_gross;
    }

    public function getSupplierSku(): ?string
    {
        return $this->supplier_sku;
    }

    public function getIdSupplier(): ?int
    {
        return $this->id_supplier;
    }

    public function getSupplierName(): ?string
    {
        return $this->supplier_name;
    }

    public function isEditablePriceByFranchisee(): ?bool
    {
        return $this->editable_price_by_franchisee;
    }

    public function getLeadTimeHours(): ?int
    {
        return $this->lead_time_hours;
    }
    public function isDefault()
    {
        return $this->is_default_pack;
    }
    public function getSupplier()
    {
        return $this->supplier;
    }
    public function getBaseUnitPriceNet()
    {
        return $this->base_unit_price_net;
    }
    public function getBaseUnitPriceGross()
    {
        return $this->base_unit_price_gross;
    }

    public function getDisplayLabel(): string
    {
        $supplierName = $this->supplier_name ?? '–';
        $sku = $this->supplier_sku ?? '–';
        $size = $this->package_size_in_base_unit;
        $unit = $this->unit_name;

        return "{$supplierName} – SKU: {$sku} – {$size} {$unit}";
    }

    public static function fromArray(array $data, ?MaterialSupplierModel $supplier = null) : self
    {
        return new self([
            'id' => $data['id'] ?? null,
            'id_material' => $data['id_material'] ?? null,
            'country_code' => $data['country_code'] ?? null,
            'added_by_id_shop' => $data['added_by_id_shop'] ?? null,
            'identifier_type' => $data['identifier_type'] ?? null,
            'identifier_value' => $data['identifier_value'] ?? null,
            'identifier_regex' => $data['identifier_regex'] ?? null,
            'package_size_in_base_unit' => $data['package_size_in_base_unit'] ?? null,
            'id_unit' => $data['id_unit'] ?? null,
            'description' => $data['description'] ?? null,
            'soft_delete' => $data['soft_delete'] ?? null,
            'unit_name' => $data['unit_name'] ?? null,
            'pack_price_net' => $data['pack_price_net'] ?? null,
            'vat_rate' => $data['vat_rate'] ?? null,
            'suggested_pack_price_gross' => $data['suggested_pack_price_gross'] ?? null,
            'supplier_sku' => $data['supplier_sku'] ?? null,
            'id_supplier' => $data['id_supplier'] ?? null,
            'supplier_name' => $data['supplier_name'] ?? null,
            'editable_price_by_franchisee' => $data['editable_price_by_franchisee'] ?? false,
            'lead_time_hours' => $data['lead_time_hours'] ?? 0,
            'is_default_pack' => $data['is_default_pack'] ?? false,
            'base_unit_price_net' => $data['base_unit_price_net'] ?? 0,
            'base_unit_price_gross' => $data['base_unit_price_gross'] ?? 0,
            'supplier' => $supplier
        ]);
    }

}