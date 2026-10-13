<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsByProductGroupModel implements \JsonSerializable {
    private $group_name;
    private $category_name;
    private $product_name;
    private $product_portion_label;
    private $sold_qty;
    private $sold_portion_quantity;
    private $full_product_equivalent;
    private $total_earning;
    private $total_cost;
    private $total_cost_gross;


    public function __construct($data) {
        $this->group_name = $data['group_name'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->product_name = $data['product_name'] ?? null;
        $this->product_portion_label = $data['product_portion_label'] ?? null;
        $this->sold_qty = $data['sold_qty'] ?? null;
        $this->sold_portion_quantity = $data['sold_portion_quantity'] ?? $data['sold_qty'] ?? null;
        $this->full_product_equivalent = $data['full_product_equivalent'] ?? $data['sold_qty'] ?? null;
        $this->total_earning = $data['total_earning'] ?? null;
        $this->total_cost = $data['total_cost'] ?? null;
        $this->total_cost_gross = $data['total_cost_gross'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'group_name' => $this->group_name,
            'category_name' => $this->category_name,
            'product_name' => $this->product_name,
            'product_portion_label' => $this->product_portion_label,
            'sold_qty' => $this->sold_qty,
            'sold_portion_quantity' => $this->sold_portion_quantity,
            'full_product_equivalent' => $this->full_product_equivalent,
            'total_earning' => $this->total_earning,
            'total_cost' => $this->total_cost,
            'total_cost_gross' => $this->total_cost_gross
        ];
    }

    public function getGroupName() {
        return $this->group_name;
    }

    public function getCategoryName() {
        return $this->category_name;
    }

    public function getProductName() {
        return $this->product_name;
    }

    public function getSoldQty() {
        return $this->sold_qty;
    }

    public function getSoldPortionQuantity() {
        return $this->sold_portion_quantity;
    }

    public function getFullProductEquivalent() {
        return $this->full_product_equivalent;
    }

    public function getProductPortionLabel() {
        return $this->product_portion_label;
    }

    public function getTotalEarning() {
        return $this->total_earning;
    }

    public function getTotalCost() {
        return $this->total_cost;
    }

    public function getTotalCostGross() {
        return $this->total_cost_gross;
    }
}
