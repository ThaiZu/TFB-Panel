<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class SalesStatisticsDailyComparationModel implements \JsonSerializable {
    private $day_date;
    private $transactions_qty;
    private $total_receipt_value;
    private $total_sold_products;
    private $avg_receipt_value;
    private $avg_products_per_receipt;


    public function __construct($data) {
        $this->day_date = $data['day_date'] ?? null;
        $this->transactions_qty = $data['transactions_qty'] ?? null;
        $this->total_receipt_value = $data['total_receipt_value'] ?? null;
        $this->total_sold_products = $data['total_sold_products'] ?? null;
        $this->avg_receipt_value = $data['avg_receipt_value'] ?? null;
        $this->avg_products_per_receipt = $data['avg_products_per_receipt'] ?? null;


    }

    public function jsonSerialize(): array {
        return [
            'day_date' => $this->day_date,
            'transactions_qty' => $this->transactions_qty,
            'total_receipt_value' => $this->total_receipt_value,
            'total_sold_products' => $this->total_sold_products,
            'avg_receipt_value' => $this->avg_receipt_value,
            'avg_products_per_receipt' => $this->avg_products_per_receipt

        ];
    }
    
    public function getDayDate() {
        return $this->day_date;
    }
    
    public function getTransactionsQty() {
        return $this->transactions_qty;
    }
    
    public function getTotalReceiptValue() {
        return $this->total_receipt_value;
    }
    
    public function getTotalSoldProducts() {
        return $this->total_sold_products;
    }
    
    public function getAvgReceiptValue() {
        return $this->avg_receipt_value;
    }
    
    public function getAvgProductsPerReceipt() {
        return $this->avg_products_per_receipt;
    }



}