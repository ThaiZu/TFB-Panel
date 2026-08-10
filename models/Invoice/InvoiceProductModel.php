<?php
namespace App\User\Models\Invoice;

use JsonSerializable;

class InvoiceProductModel implements JsonSerializable {

    private $id;
    private $id_invoice;
    private $group_key;
    private $id_transaction;
    private $ticket_key;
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
    private $sell_date;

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

    public function getId() { return $this->id; }
    public function getGroupKey() { return $this->group_key; }

    public function getIdInvoice() { return $this->id_invoice; }

    public function getIdTransaction() { return $this->id_transaction; }

    public function getTicketKey() { return $this->ticket_key; }

    public function getIdProduct() { return $this->id_product; }

    public function getProductName() { return $this->product_name; }

    public function getDisplayProductName()
    {
        if ($this->product_portion_label && !str_contains((string)$this->product_name, (string)$this->product_portion_label)) {
            return trim((string)$this->product_name . ' - ' . $this->product_portion_label);
        }

        return $this->product_name;
    }

    public function getIdProductPortion() { return $this->id_product_portion; }

    public function getProductPortionLabel() { return $this->product_portion_label; }

    public function getUnitGrossPrice() { return $this->unit_gross_price; }

    public function getQuantity() { return $this->quantity; }

    public function getItemTaxPerc() { return $this->item_tax_perc; }

    public function getItemDiscountValue() { return $this->item_discount_value; }

    public function getTotalGrossValueAfterDiscount() { return $this->total_gross_value_after_discount; }

    public function getTotalTaxValueAfterDiscount() { return $this->total_tax_value_after_discount; }

    public function getSellDate() { return $this->sell_date; }
}
