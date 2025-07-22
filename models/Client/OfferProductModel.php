<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class OfferProductModel implements \JsonSerializable{

    private $id;
    private $id_offer;
    private $id_product;
    private $product_name;
    private $quantity;
    private $unit_price;
    private $discount_value;
    private $discount_amount;
    private $id_discount_type;
    private $final_total_price;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_offer = $data['id_offer'] ?? null;
        $this->id_product = $data['id_product'] ?? null;
        $this->product_name = $data['product_name'] ?? null;
        $this->quantity = $data['quantity'] ?? null;
        $this->unit_price = $data['unit_price'] ?? null;
        $this->discount_value = $data['discount_value'] ?? null;
        $this->discount_amount = $data['discount_amount'] ?? null;
        $this->id_discount_type = $data['id_discount_type'] ?? null;
        $this->final_total_price = $data['final_total_price'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'id_offer' => $this->id_offer,
            'id_product' => $this->id_product,
            'product_name' => $this->product_name,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'discount_value' => $this->discount_value,
            'discount_amount' => $this->discount_amount,
            'id_discount_type' => $this->id_discount_type,
            'final_total_price' => $this->final_total_price
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdOffer() {
        return $this->id_offer;
    }

    public function getIdProduct() {
        return $this->id_product;
    }

    public function getProductName() {
        return $this->product_name;
    }

    public function getQuantity() {
        return $this->quantity;
    }

    public function getUnitPrice() {
        return $this->unit_price;
    }

    public function getDiscountValue() {
        return $this->discount_value;
    }

    public function getDiscountAmount() {
        return $this->discount_amount;
    }

    public function getIdDiscountType() {
        return $this->id_discount_type;
    }

    public function getFinalTotalPrice() {
        return $this->final_total_price;
    }

}
