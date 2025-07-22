<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class ProductModel implements \JsonSerializable{
    private $id_brand;
    private $id;
    private $name;
    private $id_category;
    private $tax_val_perc;
    private $is_divisible;
    private $is_active;
    private $single_weight;
    private $is_vegetarian;
    private $id_recipe;
    private $id_positioning;
    private $id_storage;
    private $is_prepared_before_sales;
    private $nutriscore;
    private $allergene;
    private $suggested_sale_price;
    private $quantity_per_label;
    private $category_name;
    private $positioning_name;
    private $positioning_description;
    private $storage_name;
    private $storage_description;
    private $portion_price;
    private $max_portion_price;
    private $in_stock;

    /**
     * Konstruktor klasy ProductModel
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->tax_val_perc = $data['tax_val_perc'] ?? $data['tax_value_percent'] ?? null;
        $this->is_divisible = $data['is_divisible'] ?? null;
        $this->is_active = $data['is_active'] ?? null;
        $this->single_weight = $data['single_weight'] ?? null;
        $this->is_vegetarian = $data['is_vegetarian'] ?? null;
        $this->id_recipe = $data['id_recipe'] ?? null;
        $this->id_positioning = $data['id_positioning'] ?? null;
        $this->id_storage = $data['id_storage'] ?? null;
        $this->is_prepared_before_sales = $data['is_prepared_before_sales'] ?? null;
        $this->nutriscore = $data['nutriscore'] ?? null;
        $this->allergene = $data['allergene'] ?? null;
        $this->suggested_sale_price = $data['suggested_sale_price'] ?? null;
        $this->quantity_per_label = $data['quantity_per_label'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->positioning_name = $data['positioning_name'] ?? null;
        $this->positioning_description = $data['positioning_description'] ?? null;
        $this->storage_name = $data['storage_name'] ?? null;
        $this->storage_description = $data['storage_description'] ?? null;
        $this->portion_price = $data['portion_price'] ?? null;
        $this->max_portion_price = $data['max_portion_price'] ?? null;
        $this->in_stock = $data['in_stock'] ?? null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'name' => $this->name,
            'id_category' => $this->id_category,
            'tax_val_perc' => $this->tax_val_perc,
            'is_divisible' => $this->is_divisible,
            'is_active' => $this->is_active,
            'single_weight' => $this->single_weight,
            'is_vegetarian' => $this->is_vegetarian,
            'id_recipe' => $this->id_recipe,
            'id_positioning' => $this->id_positioning,
            'id_storage' => $this->id_storage,
            'is_prepared_before_sales' => $this->is_prepared_before_sales,
            'nutriscore' => $this->nutriscore,
            'allergene' => $this->allergene,
            'suggested_sale_price' => $this->suggested_sale_price,
            'quantity_per_label' => $this->quantity_per_label,
            'category_name' => $this->category_name,
            'positioning_name' => $this->positioning_name,
            'positioning_description' => $this->positioning_description,
            'storage_name' => $this->storage_name,
            'storage_description' => $this->storage_description,
            'portion_price' => $this->portion_price,
            'max_portion_price' => $this->max_portion_price,
            'in_stock' => $this->in_stock
        ];
    }


    // Gettery

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getIdCategory() {
        return $this->id_category;
    }

    public function getTaxValPerc() {
        return $this->tax_val_perc;
    }

    public function getIsDivisible() {
        return $this->is_divisible;
    }

    public function getIsActive() {
        return $this->is_active;
    }

    public function getSingleWeight() {
        return $this->single_weight;
    }

    public function getIsVegetarian() {
        return $this->is_vegetarian;
    }

    public function getIdRecipe() {
        return $this->id_recipe;
    }

    public function getIdPositioning() {
        return $this->id_positioning;
    }

    public function getIdStorage() {
        return $this->id_storage;
    }

    public function getIsPreparedBeforeSales() {
        return $this->is_prepared_before_sales;
    }

    public function getNutriscore() {
        return $this->nutriscore;
    }

    public function getAllergene() {
        return $this->allergene;
    }

    public function getSuggestedSalePrice() {
        return $this->suggested_sale_price;
    }

    public function getQuantityPerLabel() {
        return $this->quantity_per_label;
    }

    public function getCategoryName()
    {
        return $this->category_name;
    }

    public function getStorageName()
    {
        return $this->storage_name;
    }

    public function getStorageDescription()
    {
        return $this->storage_description;
    }

    public function getPositioningName()
    {
        return $this->positioning_name;
    }

    public function getPositioningDescription()
    {
        return $this->positioning_description;
    }

    public function getPortionPrice()
    {
        return $this->portion_price;
    }

    public function getMaxPortionPrice()
    {
        return $this->max_portion_price;
    }

    public function getInStock()
    {
        return $this->in_stock;
    }


}
