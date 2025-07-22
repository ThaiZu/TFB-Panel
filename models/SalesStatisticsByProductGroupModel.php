<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsByProductGroupModel implements \JsonSerializable {
    private $group_name;
    private $category_name;
    private $product_name;
    private $sold_qty;
    private $total_earning;
    private $total_cost;


    public function __construct($data) {
        $this->group_name = $data['group_name'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->product_name = $data['product_name'] ?? null;
        $this->sold_qty = $data['sold_qty'] ?? null;
        $this->total_earning = $data['total_earning'] ?? null;
        $this->total_cost = $data['total_cost'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'group_name' => $this->group_name,
            'category_name' => $this->category_name,
            'product_name' => $this->product_name,
            'sold_qty' => $this->sold_qty,
            'total_earning' => $this->total_earning,
            'total_cost' => $this->total_cost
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

    public function getTotalEarning() {
        return $this->total_earning;
    }

    public function getTotalCost() {
        return $this->total_cost;
    }
}