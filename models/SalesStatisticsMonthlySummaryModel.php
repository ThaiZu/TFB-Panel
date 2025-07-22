<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsMonthlySummaryModel implements \JsonSerializable {

    private $period;
    private $transactions_count;
    private $total_sales;
    private $total_tax;
    private $peak_clients;
    private $avg_ticket_value;
    private $avg_transactions_count;
    private $avg_products_per_transaction;
    private $material_cost;
    private $shop_cost;
    private $employee_cost;
    private $net_income;
    private $employee_cost_share;
    private $material_cost_share;
    private $shop_cost_share;
    private $profit_margin;

    public function __construct($data) {
        $this->period = $data['period'] ?? null;
        $this->transactions_count = $data['transactions_count'] ?? null;
        $this->total_sales = $data['total_sales'] ?? null;
        $this->total_tax = $data['total_tax'] ?? null;
        $this->peak_clients = $data['peak_clients'] ?? null;
        $this->avg_ticket_value = $data['avg_ticket_value'] ?? null;
        $this->avg_transactions_count = $data['avg_transactions_count'] ?? null;
        $this->avg_products_per_transaction = $data['avg_products_per_transaction'] ?? null;
        $this->material_cost = $data['material_cost'] ?? null;
        $this->shop_cost = $data['shop_cost'] ?? null;
        $this->employee_cost = $data['employee_cost'] ?? null;
        $this->net_income = $data['net_income'] ?? null;
        $this->employee_cost_share = $data['employee_cost_share'] ?? null;
        $this->material_cost_share = $data['material_cost_share'] ?? null;
        $this->shop_cost_share = $data['shop_cost_share'] ?? null;
        $this->profit_margin = $data['profit_margin'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'period' => $this->period,
            'transactions_count' => $this->transactions_count,
            'total_sales' => $this->total_sales,
            'total_tax' => $this->total_tax,
            'peak_clients' => $this->peak_clients,
            'avg_ticket_value' => $this->avg_ticket_value,
            'avg_transactions_count' => $this->avg_transactions_count,
            'avg_products_per_transaction' => $this->avg_products_per_transaction,
            'material_cost' => $this->material_cost,
            'shop_cost' => $this->shop_cost,
            'employee_cost' => $this->employee_cost,
            'net_income' => $this->net_income,
            'employee_cost_share' => $this->employee_cost_share,
            'material_cost_share' => $this->material_cost_share,
            'shop_cost_share' => $this->shop_cost_share,
            'profit_margin' => $this->profit_margin
        ];
    }

    public function getPeriod() {
        return $this->period;
    }

    public function getTransactionsCount() {
        return $this->transactions_count;
    }

    public function getTotalSales() {
        return $this->total_sales;
    }

    public function getTotalTax() {
        return $this->total_tax;
    }

    public function getPeakClients() {
        return $this->peak_clients;
    }

    public function getAvgTicketValue() {
        return $this->avg_ticket_value;
    }

    public function getAvgTransactionsCount() {
        return $this->avg_transactions_count;
    }

    public function getAvgProductsPerTransaction() {
        return $this->avg_products_per_transaction;
    }

    public function getMaterialCost() {
        return $this->material_cost;
    }

    public function getShopCost() {
        return $this->shop_cost;
    }

    public function getEmployeeCost() {
        return $this->employee_cost;
    }

    public function getNetIncome() {
        return $this->net_income;
    }

    public function getEmployeeCostShare() {
        return $this->employee_cost_share;
    }

    public function getMaterialCostShare() {
        return $this->material_cost_share;
    }

    public function getShopCostShare() {
        return $this->shop_cost_share;
    }

    public function getProfitMargin() {
        return $this->profit_margin;
    }


}