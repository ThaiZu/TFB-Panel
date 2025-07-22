<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsEmployeeModel implements \JsonSerializable {
    private $display_name;
    private $total_receipt_value;
    private $transactions_qty;
    private $avg_recepit_value;
    private $first_sale_time;
    private $last_sale_time;



    public function __construct($data) {
        $this->display_name = $data['display_name'] ?? null;
        $this->total_receipt_value = $data['total_receipt_value'] ?? null;
        $this->transactions_qty = $data['transactions_qty'] ?? null;
        $this->avg_recepit_value = $data['avg_recepit_value'] ?? null;
        $this->first_sale_time = $data['first_sale_time'] ?? null;
        $this->last_sale_time = $data['last_sale_time'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'display_name' => $this->display_name,
            'total_receipt_value' => $this->total_receipt_value,
            'transactions_qty' => $this->transactions_qty,
            'avg_recepit_value' => $this->avg_recepit_value,
            'first_sale_time' => $this->first_sale_time,
            'last_sale_time' => $this->last_sale_time
        ];
    }

    public function getDisplayName() {
        return $this->display_name;
    }

    public function getTotalReceiptValue() {
        return $this->total_receipt_value;
    }

    public function getTransactionsQty() {
        return $this->transactions_qty;
    }

    public function getAvgReceiptValue() {
        return $this->avg_recepit_value;
    }

    public function getFirstSaleTime() {
        return $this->first_sale_time;
    }

    public function getLastSaleTime() {
        return $this->last_sale_time;
    }
}