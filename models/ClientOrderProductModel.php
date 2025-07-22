<?php
namespace App\User\Models;

/**
 * Model dla produktów w zamówieniach klientów
 */
class ClientOrderProductModel implements \JsonSerializable {
    private $id;
    private $id_order;
    private $id_product;
    private $name;
    private $quantity;
    private $unit_gross_price;
    private $item_tax_perc;
    private $item_discount_value;
    private $total_gross_value_after_discount;
    private $total_tax_value_after_discount;

    /**
     * Konstruktor klasy ClientOrderProductModel
     *
     * @param array $data Tablica danych produktu w zamówieniu klienta
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_order = $data['id_order'] ?? null;
        $this->id_product = $data['id_product'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->quantity = $data['quantity'] ?? null;
        $this->unit_gross_price = $data['unit_gross_price'] ?? null;
        $this->item_tax_perc = $data['item_tax_perc'] ?? null;
        $this->item_discount_value = $data['item_discount_value'] ?? null;
        $this->total_gross_value_after_discount = $data['total_gross_value_after_discount'] ?? null;
        $this->total_tax_value_after_discount = $data['total_tax_value_after_discount'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_transaction' => $this->id_order,
            'id_product' => $this->id_product,
            'product_name' => $this->name,
            'unit_gross_price' => $this->unit_gross_price,
            'quantity' => $this->quantity,
            'item_tax_perc' => $this->item_tax_perc,
            'item_discount_value' => $this->item_discount_value,
            'total_gross_value_after_discount' => $this->total_gross_value_after_discount,
            'total_tax_value_after_discount' => $this->total_tax_value_after_discount
        ];
    }

    // Gettery

    public function getId() {
        return $this->id;
    }

    public function getIdOrder() {
        return $this->id_order;
    }

    public function getIdProduct() {
        return $this->id_product;
    }

    public function getName() {
        return $this->name;
    }

    public function getQuantity() {
        return $this->quantity;
    }

    public function getFormattedQuantity()
    {
        $quantity = $this->quantity;
        if (fmod($quantity, 1) == 0) {
            $quantity = number_format($quantity, 0);
        }

        return $quantity;
    }

    public function getUnitGrossPrice() {
        return $this->unit_gross_price;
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
}
