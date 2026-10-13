<?php
namespace App\User\Models;

use App\User\Models\Material\Supplier\ProductOptionModel;

/**
 * Model dla produktów
 */
class RequisitionItemModel implements \JsonSerializable
{
    private ?int $id_material;
    private ?string $material_name;
    private ?int $id_category;
    private ?string $category_name;
    private ?float $usage_period;
    private ?float $forecasted_usage;
    private ?float $in_stock_quantity;
    private ?float $minimum_quantity;
    private ?float $qty_to_order;
    private ?float $ordered_qty;
    private ?int $id_unit;
    private $in_order;
    private ?string $unit_name;
    private ?float $markup_qty;
    private ?float $base_unit_price_net;
    private ?float $vat_rate;
    private ?float $base_unit_price_gross;
    private ?float $order_by_client;
    private $source_type;
    private ?MaterialPackExtendedModel $default_pack = null;
    private $packs = [];
    private ?ProductOptionModel $product_option = null;
    private ?int $catalog_position_id = null;
    private ?string $supplier_sku = null;
    private bool $supplier_product_active = true;
    private array $availability_periods = [];
    private array $supplier_availability_periods = [];
    private ?string $supplier_availability_mode = null;
    private ?string $supplier_stock_mode = null;
    private ?float $supplier_available_packs = null;
    private ?string $photo_url = null;

    public function __construct(array $data)
    {
        $this->id_material = isset($data['id_material']) ? (int)$data['id_material'] : null;
        $this->material_name = $data['material_name'] ?? null;
        $this->id_category = isset($data['id_category']) ? (int)$data['id_category'] : null;
        $this->category_name = $data['category_name'] ?? null;
        $this->usage_period = isset($data['usage_period']) ? (float)$data['usage_period'] : null;
        $this->forecasted_usage = isset($data['forecasted_usage']) ? (float)$data['forecasted_usage'] : null;
        $this->in_stock_quantity = isset($data['in_stock_quantity']) ? (float)$data['in_stock_quantity'] : null;
        $this->minimum_quantity = isset($data['minimum_quantity']) ? (float)$data['minimum_quantity'] : null;
        $this->qty_to_order = isset($data['qty_to_order']) ? (float)$data['qty_to_order'] : null;
        $this->ordered_qty = isset($data['ordered_qty']) ? (float)$data['ordered_qty'] : null;
        $this->id_unit = isset($data['id_unit']) ? (int)$data['id_unit'] : null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->markup_qty = isset($data['markup_qty']) ? (float)$data['markup_qty'] : null;
        $this->base_unit_price_net = isset($data['base_unit_price_net']) ? (float)$data['base_unit_price_net'] : null;
        $this->vat_rate = isset($data['vat_rate']) ? (float)$data['vat_rate'] : null;
        $this->base_unit_price_gross = isset($data['base_unit_price_gross']) ? (float)$data['base_unit_price_gross'] : null;
        $this->in_order = isset($data['in_order']) ? (float)$data['in_order'] : null;
        $this->order_by_client = isset($data['order_by_client']) ? (float)$data['order_by_client'] : null;
        $this->source_type = $data['source_type'] ?? null;

        $this->default_pack = $data['default_pack'] ?? null;
        $this->packs = $data['packs'] ?? null;
        $this->product_option = $data['product_option'] ?? null;
        $this->catalog_position_id = isset($data['catalog_position_id']) ? (int) $data['catalog_position_id'] : null;
        $this->supplier_sku = $data['supplier_sku'] ?? null;
        $this->supplier_product_active = isset($data['supplier_product_active']) ? (bool) $data['supplier_product_active'] : true;
        $this->availability_periods = $data['availability_periods'] ?? [];
        $this->supplier_availability_periods = $data['supplier_availability_periods'] ?? [];
        $this->supplier_availability_mode = $data['supplier_availability_mode'] ?? null;
        $this->supplier_stock_mode = $data['supplier_stock_mode'] ?? null;
        $this->supplier_available_packs = isset($data['supplier_available_packs'])
            ? (float) $data['supplier_available_packs']
            : null;
        $this->photo_url = isset($data['photo_url']) && is_string($data['photo_url']) ? $data['photo_url'] : null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'id_category' => $this->id_category,
            'category_name' => $this->category_name,
            'usage_period' => $this->usage_period,
            'forecasted_usage' => $this->forecasted_usage,
            'in_stock_quantity' => $this->in_stock_quantity,
            'minimum_quantity' => $this->minimum_quantity,
            'qty_to_order' => $this->qty_to_order,
            'ordered_qty' => $this->ordered_qty,
            'id_unit' => $this->id_unit,
            'unit_name' => $this->unit_name,
            'markup_qty' => $this->markup_qty,
            'base_unit_price_net' => $this->base_unit_price_net,
            'vat_rate' => $this->vat_rate,
            'base_unit_price_gross' => $this->base_unit_price_gross,
            'in_order' => $this->in_order,
            'order_by_client' => $this->order_by_client,
            'packs' => $this->packs,
            'default_pack' => $this->default_pack,
            'source_type' => $this->source_type,
            'product_option' => $this->product_option,
            'availability_periods' => $this->availability_periods,
            'supplier_availability_periods' => $this->supplier_availability_periods,
            'supplier_availability_mode' => $this->supplier_availability_mode,
            'supplier_stock_mode' => $this->supplier_stock_mode,
            'supplier_available_packs' => $this->supplier_available_packs,
            'photo_url' => $this->photo_url,
        ];
    }

    public function getIdMaterial(): ?int
    {
        return $this->id_material;
    }

    public function getMaterialName(): ?string
    {
        return $this->material_name;
    }

    public function getIdCategory(): ?int
    {
        return $this->id_category;
    }

    public function getCategoryName(): ?string
    {
        return $this->category_name;
    }

    public function getUsagePeriod(): ?float
    {
        return $this->usage_period;
    }

    public function getForecastedUsage(): ?float
    {
        return $this->forecasted_usage;
    }

    public function getInStockQuantity(): ?float
    {
        return $this->in_stock_quantity;
    }

    public function getMinimumQuantity(): ?float
    {
        return $this->minimum_quantity;
    }

    public function getQtyToOrder(): ?float
    {
        return $this->qty_to_order;
    }

    public function setQtyToOrder($qty_to_order): void
    {
        $this->qty_to_order = $qty_to_order;
    }

    public function getOrderedQty(): ?float
    {
        return $this->ordered_qty;
    }

    public function getIdUnit(): ?int
    {
        return $this->id_unit;
    }

    public function getUnitName(): ?string
    {
        return $this->unit_name;
    }

    public function getMarkupQty(): ?float
    {
        return $this->markup_qty;
    }

    public function getBaseUnitPriceNet(): ?float
    {
        return $this->base_unit_price_net;
    }

    public function getVatRate(): ?float
    {
        return $this->vat_rate;
    }

    public function getBaseUnitPriceGross(): ?float
    {
        return $this->base_unit_price_gross;
    }

    public function getInOrder(): ?float
    {
        return $this->in_order;
    }

    public function getOrderByClient(): ?float
    {
        return $this->order_by_client;
    }

    public function getPacks()
    {
        return $this->packs;
    }

    public function setPacks($packs): void
    {
        $this->packs = $packs;
    }


    public function getSourceType()
    {
        return $this->source_type;
    }

    public function getDefaultPack(): ?MaterialPackExtendedModel
    {
        return $this->default_pack;
    }

    public function getCatalogPositionId(): ?int
    {
        return $this->catalog_position_id;
    }

    public function getSupplierSku(): ?string
    {
        return $this->supplier_sku;
    }

    public function getSupplierProductActive(): bool
    {
        return $this->supplier_product_active;
    }

    public function getAvailabilityPeriods(): array
    {
        return $this->availability_periods;
    }

    public function getSupplierAvailabilityPeriods(): array
    {
        return $this->supplier_availability_periods;
    }

    public function getSupplierAvailabilityMode(): ?string
    {
        return $this->supplier_availability_mode;
    }

    public function getSupplierStockMode(): ?string
    {
        return $this->supplier_stock_mode;
    }

    public function getSupplierAvailablePacks(): ?float
    {
        return $this->supplier_available_packs;
    }

    public function getPhotoUrl(): ?string
    {
        return $this->photo_url;
    }

    public function getProductOption(): ?ProductOptionModel
    {
        return $this->product_option;
    }

    public function setDefaultPack(?MaterialPackExtendedModel $defaultPack): void
    {
        $this->default_pack = $defaultPack;
    }

    public static function fromArray(
        array $data,
        array $packs = [],
        ?MaterialPackExtendedModel $defaultPack = null,
        ?ProductOptionModel $productOption = null
    ): self
    {
        return new self([
            'id_material' => $data['id_material'] ?? null,
            'material_name' => $data['material_name'] ?? null,
            'id_category' => $data['id_category'] ?? null,
            'category_name' => $data['category_name'] ?? null,
            'usage_period' => $data['usage_period'] ?? null,
            'forecasted_usage' => $data['forecasted_usage'] ?? null,
            'in_stock_quantity' => $data['in_stock_quantity'] ?? null,
            'minimum_quantity' => $data['minimum_quantity'] ?? null,
            'qty_to_order' => $data['qty_to_order'] ?? null,
            'ordered_qty' => $data['ordered_qty'] ?? null,
            'id_unit' => $data['id_unit'] ?? null,
            'unit_name' => $data['unit_name'] ?? null,
            'markup_qty' => $data['markup_qty'] ?? null,
            'base_unit_price_net' => $data['base_unit_price_net'] ?? null,
            'vat_rate' => $data['vat_rate'] ?? null,
            'base_unit_price_gross' => $data['base_unit_price_gross'] ?? null,
            'in_order' => $data['in_order'] ?? null,
            'order_by_client' => $data['order_by_client'] ?? null,
            'source_type' => $data['source_type'] ?? null,
            'default_pack' => $defaultPack,
            'packs' => $packs,
            'product_option' => $productOption,
            'catalog_position_id' => $data['catalog_position_id'] ?? null,
            'supplier_sku' => $data['supplier_sku'] ?? null,
            'supplier_product_active' => $data['supplier_product_active'] ?? true,
            'availability_periods' => $data['availability_periods'] ?? [],
            'supplier_availability_periods' => $data['supplier_availability_periods'] ?? [],
            'supplier_availability_mode' => $data['supplier_availability_mode'] ?? null,
            'supplier_stock_mode' => $data['supplier_stock_mode'] ?? null,
            'supplier_available_packs' => $data['supplier_available_packs'] ?? null,
            'photo_url' => $data['photo_url'] ?? null,
        ]);
    }
}
