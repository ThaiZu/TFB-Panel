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
    private $b2b_transactions_count;
    private $b2b_unique_clients_count;
    private $b2b_total_sales;
    private $webshop_pickup_count;
    private $webshop_pickup_sales;
    private $webshop_delivery_count;
    private $webshop_delivery_sales;
    private $sales_before_corrections;
    private $corrections_created;
    private $corrections_cancelled_reversals;
    private $corrections_net_effect;
    private $sales_after_corrections;
    private $corrections_count_created;
    private $corrections_count_cancelled;
    private $corrections_by_refund_payment_type;
    private $correction_financials;
    private $margin_correction_note;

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
        $this->b2b_transactions_count = $data['b2b_transactions_count'] ?? 0;
        $this->b2b_unique_clients_count = $data['b2b_unique_clients_count'] ?? 0;
        $this->b2b_total_sales = $data['b2b_total_sales'] ?? 0;
        $this->webshop_pickup_count = $data['webshop_pickup_count'] ?? 0;
        $this->webshop_pickup_sales = $data['webshop_pickup_sales'] ?? 0;
        $this->webshop_delivery_count = $data['webshop_delivery_count'] ?? 0;
        $this->webshop_delivery_sales = $data['webshop_delivery_sales'] ?? 0;
        $this->sales_before_corrections = $data['sales_before_corrections'] ?? null;
        $this->corrections_created = $data['corrections_created'] ?? null;
        $this->corrections_cancelled_reversals = $data['corrections_cancelled_reversals'] ?? null;
        $this->corrections_net_effect = $data['corrections_net_effect'] ?? null;
        $this->sales_after_corrections = $data['sales_after_corrections'] ?? null;
        $this->corrections_count_created = $data['corrections_count_created'] ?? 0;
        $this->corrections_count_cancelled = $data['corrections_count_cancelled'] ?? 0;
        $this->corrections_by_refund_payment_type = $data['corrections_by_refund_payment_type'] ?? [];
        $this->correction_financials = $data['correction_financials'] ?? [];
        $this->margin_correction_note = $data['margin_correction_note'] ?? null;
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
            'profit_margin' => $this->profit_margin,
            'b2b_transactions_count' => $this->b2b_transactions_count,
            'b2b_unique_clients_count' => $this->b2b_unique_clients_count,
            'b2b_total_sales' => $this->b2b_total_sales,
            'webshop_pickup_count' => $this->webshop_pickup_count,
            'webshop_pickup_sales' => $this->webshop_pickup_sales,
            'webshop_delivery_count' => $this->webshop_delivery_count,
            'webshop_delivery_sales' => $this->webshop_delivery_sales,
            'sales_before_corrections' => $this->sales_before_corrections,
            'corrections_created' => $this->corrections_created,
            'corrections_cancelled_reversals' => $this->corrections_cancelled_reversals,
            'corrections_net_effect' => $this->corrections_net_effect,
            'sales_after_corrections' => $this->sales_after_corrections,
            'corrections_count_created' => $this->corrections_count_created,
            'corrections_count_cancelled' => $this->corrections_count_cancelled,
            'corrections_by_refund_payment_type' => $this->corrections_by_refund_payment_type,
            'correction_financials' => $this->correction_financials,
            'margin_correction_note' => $this->margin_correction_note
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