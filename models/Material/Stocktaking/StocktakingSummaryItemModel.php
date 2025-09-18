<?php
namespace App\User\Models;

class StocktakingSummaryItemModel implements \JsonSerializable
{
    private $id_stocktaking;
    private $id;
    private $id_material;
    private $material_name;
    private $id_category;
    private $category_name;
    private $previous_balance_in_base_unit;
    private $counted_quantity_in_base_unit;
    private $difference;
    private $avg_base_unit_price_net;
    private $base_unit_price_gross;
    private $total_value_net;
    private $total_value_gross;
    private $pack_quantity;
    private $currency;

    public function __construct(array $data)
    {
        $this->id_stocktaking = $data['id_stocktaking'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->id_material = $data['id_material'] ?? null;
        $this->material_name = $data['material_name'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->previous_balance_in_base_unit = $data['previous_balance_in_base_unit'] ?? null;
        $this->counted_quantity_in_base_unit = $data['counted_quantity_in_base_unit'] ?? null;
        $this->difference = $data['difference'] ?? null;
        $this->avg_base_unit_price_net = $data['avg_base_unit_price_net'] ?? null;
        $this->base_unit_price_gross = $data['base_unit_price_gross'] ?? null;
        $this->total_value_net = $data['total_value_net'] ?? null;
        $this->total_value_gross = $data['total_value_gross'] ?? null;
        $this->pack_quantity = $data['pack_quantity'] ?? null;
        $this->currency = $data['currency'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id_stocktaking' => $this->id_stocktaking,
            'id' => $this->id,
            'id_material' => $this->id_material,
            'material_name' => $this->material_name,
            'id_category' => $this->id_category,
            'category_name' => $this->category_name,
            'previous_balance_in_base_unit' => $this->previous_balance_in_base_unit,
            'counted_quantity_in_base_unit' => $this->counted_quantity_in_base_unit,
            'difference' => $this->difference,
            'avg_base_unit_price_net' => $this->avg_base_unit_price_net,
            'base_unit_price_gross' => $this->base_unit_price_gross,
            'total_value_net' => $this->total_value_net,
            'total_value_gross' => $this->total_value_gross,
            'pack_quantity' => $this->pack_quantity,
            'currency' => $this->currency,
        ];
    }

    // Gettery
    public function getIdStocktaking() { return $this->id_stocktaking; }
    public function getId() { return $this->id; }
    public function getIdMaterial() { return $this->id_material; }
    public function getMaterialName() { return $this->material_name; }
    public function getIdCategory() { return $this->id_category; }
    public function getCategoryName() { return $this->category_name; }
    public function getPreviousBalanceInBaseUnit() { return $this->previous_balance_in_base_unit; }
    public function getCountedQuantityInBaseUnit() { return $this->counted_quantity_in_base_unit; }
    public function getDifference() { return $this->difference; }
    public function getAvgBaseUnitPriceNet() { return $this->avg_base_unit_price_net; }
    public function getBaseUnitPriceGross() { return $this->base_unit_price_gross; }
    public function getTotalValueNet() { return $this->total_value_net; }
    public function getTotalValueGross() { return $this->total_value_gross; }
    public function getPackQuantity() { return $this->pack_quantity; }
    public function getCurrency() { return $this->currency; }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }
}
