<?php
namespace App\User\Models;

/**
 * Model dla produktów w transakcjach
 */
class TransactionProductModel implements \JsonSerializable {
    private $id;
    private $id_transaction;
    private $id_product;
    private $id_product_portion;
    private $product_portion_id;
    private $product_portion_type;
    private $product_portion_label;
    private $product_name;
    private $unit_gross_price;
    private $quantity;
    private $item_tax_perc;
    private $item_discount_value;
    private $total_gross_value_after_discount;
    private $total_tax_value_after_discount;
    private $personal_discount_value;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_transaction = $data['id_transaction'] ?? null;
        $this->id_product = $data['id_product'] ?? null;
        $this->id_product_portion = $data['id_product_portion'] ?? $data['product_portion_id'] ?? null;
        $this->product_portion_id = $data['product_portion_id'] ?? $data['id_product_portion'] ?? null;
        $this->product_portion_type = $data['product_portion_type'] ?? null;
        $this->product_portion_label = $data['product_portion_label'] ?? null;
        $this->product_name = $data['product_name'] ?? null;
        $this->unit_gross_price = $data['unit_gross_price'] ?? null;
        $this->quantity = $data['quantity'] ?? null;
        $this->item_tax_perc = $data['item_tax_perc'] ?? null;
        $this->item_discount_value = $data['item_discount_value'] ?? null;
        $this->total_gross_value_after_discount = $data['total_gross_value_after_discount'] ?? null;
        $this->total_tax_value_after_discount = $data['total_tax_value_after_discount'] ?? null;
        $this->personal_discount_value = $data['personal_discount_value'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_transaction' => $this->id_transaction,
            'id_product' => $this->id_product,
            'id_product_portion' => $this->id_product_portion,
            'product_portion_id' => $this->product_portion_id,
            'product_portion_type' => $this->product_portion_type,
            'product_portion_label' => $this->product_portion_label,
            'product_name' => $this->product_name,
            'unit_gross_price' => $this->unit_gross_price,
            'quantity' => $this->quantity,
            'item_tax_perc' => $this->item_tax_perc,
            'item_discount_value' => $this->item_discount_value,
            'total_gross_value_after_discount' => $this->total_gross_value_after_discount,
            'total_tax_value_after_discount' => $this->total_tax_value_after_discount,
            'personal_discount_value' => $this->personal_discount_value
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdTransaction() {
        return $this->id_transaction;
    }

    public function getIdProduct() {
        return $this->id_product;
    }

    public function getProductName() {
        return $this->product_name;
    }

    public function getDisplayProductName() {
        if ($this->product_portion_label && !str_contains((string)$this->product_name, (string)$this->product_portion_label)) {
            return trim((string)$this->product_name . ' - ' . $this->product_portion_label);
        }

        return $this->product_name;
    }

    public function getIdProductPortion() {
        return $this->id_product_portion;
    }

    public function getProductPortionLabel() {
        return $this->product_portion_label;
    }

    public function getUnitGrossPrice() {
        return $this->unit_gross_price;
    }

    public function getQuantity() {
        return $this->quantity;
    }

    public function getItemTaxPerc() {
        return $this->item_tax_perc;
    }

    public function getItemDiscountValue() {
        return $this->item_discount_value;
    }

    public function getTotalGrossValueAfterDiscount() {
        return $this->total_gross_value_after_discount;
    }

    public function getTotalTaxValueAfterDiscount() {
        return $this->total_tax_value_after_discount;
    }

    public function getPersonalDiscountValue() {
        return $this->personal_discount_value;
    }
}
