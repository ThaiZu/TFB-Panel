<?php

class ShopCostModel implements JsonSerializable{
    private $id;
    private $id_shop;
    private $id_cost;
    private $cost_name;
    private $date;
    private $amount;
    private $description;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_cost = $data['id_cost'] ?? null;
        $this->cost_name = $data['cost_name'] ?? null;
        $this->date = $data['date'] ?? null;
        $this->amount = $data['amount'] ?? null;
        $this->description = $data['description'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'id_cost' => $this->id_cost,
            'cost_name' => $this->cost_name,
            'date' => $this->date,
            'amount' => $this->amount,
            'description' => $this->description
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getIdCost() {
        return $this->id_cost;
    }

    public function getCostName() {
        return $this->cost_name;
    }

    public function getDate() {
        return $this->date;
    }

    public function getAmount() {
        return $this->amount;
    }

    public function getDescription() {
        return $this->description;
    }

}