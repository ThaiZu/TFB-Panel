<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsDailySummaryModel implements \JsonSerializable {

    private $date;
    private $cost_complete;
    private $cost_details;
    private $partial_economics;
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
        $this->cost_complete = $data['cost_complete'] ?? (($data['material_cost'] ?? null) !== null);
        $this->cost_details = $data['cost_details'] ?? [];
        $this->partial_economics = $data['partial_economics'] ?? [];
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
            'cost_complete' => $this->cost_complete,
            'cost_details' => $this->cost_details,
            'partial_economics' => $this->partial_economics,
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
            'profit_margin' => $this->profit_margin,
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