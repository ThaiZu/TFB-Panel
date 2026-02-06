<?php
namespace App\User\Models\Invoice;

use JsonSerializable;

class InvoiceGroupedProductModel implements JsonSerializable {

    private $id_product;
    private $group_key;
    private $product_name;
    private $unit_gross_price;
    private $quantity;
    private $quantity_original;
    private $quantity_after_corrections;
    private $item_tax_perc;
    private $item_discount_value;
    private $total_gross_value_after_discount;
    private $total_tax_value_after_discount;

    public function __construct($data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function jsonSerialize(): array {
        return get_object_vars($this);
    }

    // GETTERS

    public function getGroupKey()
    {
        return $this->group_key;
    }

    public function getIdProduct() { return $this->id_product; }

    public function getProductName() { return $this->product_name; }

    public function getUnitGrossPrice() { return $this->unit_gross_price; }

    public function getQuantity() { return $this->quantity; }

    public function getQuantityOriginal() { return $this->quantity_original; }

    public function getQuantityAfterCorrections() { return $this->quantity_after_corrections; }

    public function getItemTaxPerc() { return $this->item_tax_perc; }

    public function getItemDiscountValue() { return $this->item_discount_value; }

    public function getTotalGrossValueAfterDiscount() { return $this->total_gross_value_after_discount; }

    public function getTotalTaxValueAfterDiscount() { return $this->total_tax_value_after_discount; }
}
