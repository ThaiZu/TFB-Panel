<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsHourlyDistributionModel implements \JsonSerializable {
    private $hour_from;
    private $hour_to;
    private $transactions_qty;
    private $take_away_qty;
    private $eat_in_qty;
    private $delivery_qty;
    private $income;
    private $material_cost;
    private $employee_cost;
    private $employee_qty;
    private $employee_productivity_ratio;
    private $total_margin;



    public function __construct($data) {
        $this->hour_from = $data['hour_from'] ?? null;
        $this->hour_to = $data['hour_to'] ?? null;
        $this->transactions_qty = $data['transactions_qty'] ?? null;
        $this->take_away_qty = $data['take_away_qty'] ?? null;
        $this->eat_in_qty = $data['eat_in_qty'] ?? null;
        $this->delivery_qty = $data['delivery_qty'] ?? null;
        $this->income = $data['income'] ?? null;
        $this->material_cost = $data['material_cost'] ?? null;
        $this->employee_cost = $data['employee_cost'] ?? null;
        $this->employee_qty = $data['employee_qty'] ?? null;
        $this->employee_productivity_ratio = $data['employee_productivity_ratio'] ?? null;
        $this->total_margin = $data['total_margin'] ?? null;

    }

    public function jsonSerialize(): array {
        return [
            'hour_from' => $this->hour_from,
            'hour_to' => $this->hour_to,
            'transactions_qty' => $this->transactions_qty,
            'take_away_qty' => $this->take_away_qty,
            'eat_in_qty' => $this->eat_in_qty,
            'delivery_qty' => $this->delivery_qty,
            'income' => $this->income,
            'material_cost' => $this->material_cost,
            'employee_cost' => $this->employee_cost,
            'employee_qty' => $this->employee_qty,
            'employee_productivity_ratio' => $this->employee_productivity_ratio,
            'total_margin' => $this->total_margin
        ];
    }

    public function getHourFrom() {
        return $this->hour_from;
    }

    public function getHourTo() {
        return $this->hour_to;
    }

    public function getTransactionsQty() {
        return $this->transactions_qty;
    }

    public function getTakeAwayQty() {
        return $this->take_away_qty;
    }

    public function getEatInQty() {
        return $this->eat_in_qty;
    }

    public function getDeliveryQty() {
        return $this->delivery_qty;
    }

    public function getIncome() {
        return $this->income;
    }

    public function getMaterialCost() {
        return $this->material_cost;
    }

    public function getEmployeeCost() {
        return $this->employee_cost;
    }

    public function getEmployeeQty() {
        return $this->employee_qty;
    }

    public function getEmployeeProductivityRatio() {
        return $this->employee_productivity_ratio;
    }

    public function getTotalMargin() {
        return $this->total_margin;
    }
}