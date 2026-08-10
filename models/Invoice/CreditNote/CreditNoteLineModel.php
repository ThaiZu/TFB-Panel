<?php
namespace App\User\Models\Invoice\CreditNote;

use JsonSerializable;

class CreditNoteLineModel implements JsonSerializable
{
    private $group_key;
    private $id_product;
    private $id_product_portion;
    private $product_portion_id;
    private $product_portion_type;
    private $product_portion_label;
    private $product_name;

    private $vat_rate;
    private $unit_gross_price;
    private $quantity;

    private $net;
    private $vat;
    private $gross;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }

    // GETTERS (pod Twojego twiga/JS)
    public function getGroupKey() { return $this->group_key; }

    public function getIdProduct() { return $this->id_product; }

    public function getProductName() { return $this->product_name; }

    public function getDisplayProductName()
    {
        if ($this->product_portion_label && !str_contains((string)$this->product_name, (string)$this->product_portion_label)) {
            return trim((string)$this->product_name . ' - ' . $this->product_portion_label);
        }

        return $this->product_name;
    }

    public function getVatRate() { return $this->vat_rate; }
    public function getItemTaxPerc() { return $this->vat_rate; } // alias

    public function getUnitGrossPrice() { return $this->unit_gross_price; }

    public function getQuantity() { return $this->quantity; }
    public function getQuantityAfterCorrections() { return $this->quantity; } // alias do starego UI

    public function getNet() { return $this->net; }
    public function getVat() { return $this->vat; }
    public function getGross() { return $this->gross; }
    public function getTotalGrossValueAfterDiscount() { return $this->gross; } // alias
}
