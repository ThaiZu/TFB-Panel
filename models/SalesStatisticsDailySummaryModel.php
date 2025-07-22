<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsDailySummaryModel implements \JsonSerializable {

    private $date;
    private $transactions;
    private $income;
    private $tax;
    private $employee_cost;
    private $employee_cost_share;
    private $material_cost;
    private $material_cost_share;
    private $shop_cost;
    private $shop_cost_share;
    private $total_cost;
    private $profit;
    private $profit_margin;

    public function __construct($data) {
        $this->date = $data['date'] ?? null;
        $this->transactions = $data['transactions'] ?? null;
        $this->income = $data['income'] ?? null;
        $this->tax = $data['tax'] ?? null;
        $this->employee_cost = $data['employee_cost'] ?? null;
        $this->employee_cost_share = $data['employee_cost_share'] ?? null;
        $this->material_cost = $data['material_cost'] ?? null;
        $this->material_cost_share = $data['material_cost_share'] ?? null;
        $this->shop_cost = $data['shop_cost'] ?? null;
        $this->shop_cost_share = $data['shop_cost_share'] ?? null;
        $this->total_cost = $data['total_cost'] ?? null;
        $this->profit = $data['profit'] ?? null;
        $this->profit_margin = $data['profit_margin'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'date' => $this->date,
            'transactions' => $this->transactions,
            'income' => $this->income,
            'tax' => $this->tax,
            'employee_cost' => $this->employee_cost,
            'employee_cost_share' => $this->employee_cost_share,
            'material_cost' => $this->material_cost,
            'material_cost_share' => $this->material_cost_share,
            'shop_cost' => $this->shop_cost,
            'shop_cost_share' => $this->shop_cost_share,
            'total_cost' => $this->total_cost,
            'profit' => $this->profit,
            'profit_margin' => $this->profit_margin
        ];
    }

    public function getDate() {
        return $this->date;
    }

    public function getTransactions() {
        return $this->transactions;
    }

    public function getIncome() {
        return $this->income;
    }

    public function getTax() {
        return $this->tax;
    }

    public function getEmployeeCost() {
        return $this->employee_cost;
    }

    public function getEmployeeCostShare() {
        return $this->employee_cost_share;
    }

    public function getMaterialCost() {
        return $this->material_cost;
    }

    public function getMaterialCostShare() {
        return $this->material_cost_share;
    }

    public function getShopCost() {
        return $this->shop_cost;
    }

    public function getShopCostShare() {
        return $this->shop_cost_share;
    }

    public function getTotalCost() {
        return $this->total_cost;
    }

    public function getProfit() {
        return $this->profit;
    }

    public function getProfitMargin() {
        return $this->profit_margin;
    }



}