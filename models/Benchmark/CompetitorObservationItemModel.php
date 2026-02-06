<?php
namespace App\User\Models\Benchmark;

/**
 * Model dla produktów w zamówieniach klientów
 */
class CompetitorObservationItemModel implements \JsonSerializable {
    private $id;
    private $observation_id;
    private $shop_id;
    private $competitor_id;
    private $name_raw;
    private $my_category_id;
    private $my_category_name;
    private $unit_type;
    private $unit_size;
    private $price;
    private $promo_price;
    private $is_promo;
    private $quality_score;
    private $notes;
    private $my_product_id;
    private $my_product_name;
    private $match_strength;
    private $created_at;


    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->observation_id = $data['observation_id'] ?? null;
        $this->shop_id = $data['shop_id'] ?? null;
        $this->competitor_id = $data['competitor_id'] ?? null;
        $this->name_raw = $data['name_raw'] ?? null;
        $this->my_category_id = $data['my_category_id'] ?? null;
        $this->my_category_name = $data['my_category_name'] ?? null;
        $this->unit_type = $data['unit_type'] ?? null;
        $this->unit_size = $data['unit_size'] ?? null;
        $this->price = $data['price'] ?? null;
        $this->promo_price = $data['promo_price'] ?? null;
        $this->is_promo = $data['is_promo'] ?? null;
        $this->quality_score = $data['quality_score'] ?? null;
        $this->notes = $data['notes'] ?? null;
        $this->my_product_id = $data['my_product_id'] ?? null;
        $this->my_product_name = $data['my_product_name'] ?? null;
        $this->match_strength = $data['match_strength'] ?? null;
        $this->created_at = $data['created_at'] ?? null;

    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'observation_id' => $this->observation_id,
            'shop_id' => $this->shop_id,
            'competitor_id' => $this->competitor_id,
            'name_raw' => $this->name_raw,
            'my_category_id' => $this->my_category_id,
            'my_category_name' => $this->my_category_name,
            'unit_type' => $this->unit_type,
            'unit_size' => $this->unit_size,
            'price' => $this->price,
            'promo_price' => $this->promo_price,
            'is_promo' => $this->is_promo,
            'quality_score' => $this->quality_score,
            'notes' => $this->notes,
            'my_product_id' => $this->my_product_id,
            'my_product_name' => $this->my_product_name,
            'match_strength' => $this->match_strength,
            'created_at' => $this->created_at
        ];
    }

    public function getId() { return $this->id; }
    public function getShopId() { return $this->shop_id; }
    public function getObservationId() { return $this->observation_id; }
    public function getCompetitorId() { return $this->competitor_id; }
    public function getNameRaw() { return $this->name_raw; }
    public function getMyCategoryId() { return $this->my_category_id; }
    public function getMyCategoryName() { return $this->my_category_name; }
    public function getUnitType() { return $this->unit_type; }
    public function getUnitSize() { return $this->unit_size; }
    public function getPrice() { return $this->price; }
    public function getPromoPrice() { return $this->promo_price; }
    public function isPromo() { return $this->is_promo; }
    public function getQualityScore() { return $this->quality_score; }
    public function getNotes() { return $this->notes; }
    public function getMyProductId() { return $this->my_product_id; }
    public function getMyProductName() { return $this->my_product_name; }
    public function getMatchStrength() { return $this->match_strength; }
    public function getCreatedAt() { return $this->created_at; }

}
