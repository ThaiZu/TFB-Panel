<?php
namespace App\User\Models;

use App\User\Models\Product\AvailabilityPeriodModel;
use App\User\Models\Product\Competence\CompetenceModel;

/**
 * Model dla produktów
 */
class ProductModel implements \JsonSerializable{
    private ?array $manufacturing = null;
    private array $economics = [];
    private array $maxPriceEconomics = [];
    public function getEconomics(): array { return $this->economics; }
    public function getMaxPriceEconomics(): array { return $this->maxPriceEconomics; }
    public function getManufacturing(): ?array { return $this->manufacturing; }
    private $id_brand;
    private $id;
    private $name;
    private $id_category;
    private $tax_val_perc;
    private $is_divisible;
    private ?bool $isPieceBased;
    private $is_active;
    private $single_weight;
    private $is_vegetarian;
    private $id_recipe;
    private $id_positioning;
    private $id_storage;
    private $id_package;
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
    private $recipe_cost_gross;
    private $recipe_cost_net;
    private $sale_price;

    private $shelf_life_minutes;
    private $expected_margin;
    private $required_competences = [];
    private $availability_periods = [];
    private $portions = [];
    /**
     * Konstruktor klasy ProductModel
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->manufacturing = $data['manufacturing'] ?? null;
        $this->economics = $data['economics'] ?? [];
        $this->maxPriceEconomics = $data['max_price_economics'] ?? [];
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->tax_val_perc = $data['tax_val_perc'] ?? $data['tax_value_percent'] ?? null;
        $this->is_divisible = $data['is_divisible'] ?? null;
        $this->isPieceBased = isset($data['is_piece_based']) ? (bool)$data['is_piece_based'] : null;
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
        $this->recipe_cost_gross = $data['recipe_cost_gross'] ?? null;
        $this->recipe_cost_net = $data['recipe_cost_net'] ?? null;
        $this->id_package = $data['id_package'] ?? null;
        $this->expected_margin = $data['expected_margin'] ?? null;
        $this->shelf_life_minutes = $data['shelf_life_minutes'] ?? null;
        $this->portions = is_array($data['portions'] ?? null) ? $data['portions'] : [];


        if(isset($data['required_competences']) && !empty($data['required_competences'])){
            foreach ($data['required_competences'] as $item) {
                $object = new CompetenceModel($item);
                $this->required_competences[] = $object;
            }
        }

        if(isset($data['availability_periods']) && !empty($data['availability_periods'])){
            foreach ($data['availability_periods'] as $item) {
                $object = new AvailabilityPeriodModel($item);
                $this->availability_periods[] = $object;
            }
        }
    }

    public function jsonSerialize(): array
    {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'manufacturing' => $this->manufacturing,
            'economics'=>$this->economics, 'max_price_economics'=>$this->maxPriceEconomics,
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
            'recipe_cost_gross' => $this->recipe_cost_gross,
            'recipe_cost_net' => $this->recipe_cost_net,
            'in_stock' => $this->in_stock,
            'id_package' => $this->id_package,
            'shelf_life_minutes' => $this->shelf_life_minutes,
            'availability_periods' => $this->availability_periods,
            'portions' => $this->portions,
            'expected_margin' => $this->expected_margin,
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

    public function getIsPieceBased(): ?bool {
        return $this->isPieceBased;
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

    public function getRecipeCostGross()
    {
        return $this->recipe_cost_gross;
    }

    public function getRecipeCostNet()
    {
        return $this->recipe_cost_net;
    }

    public function calcMarge()
    {
        if ($this->is_divisible && $this->recipe_cost_gross!==null && $this->portion_price>0) return round(($this->portion_price-$this->recipe_cost_gross)/$this->portion_price*100,0); // Legacy weighted path.
        return isset($this->economics['margin_percent']) ? (float)$this->economics['margin_percent'] : null;
    }

    public function getIdPackage()
    {
        return $this->id_package;
    }

    public function getShelfLifeMinutes()
    {
        return $this->shelf_life_minutes;
    }

    public function getExpectedMargin()
    {
        return $this->expected_margin;
    }

    public function getShelfLifeHours()
    {
        return round($this->shelf_life_minutes/60, 1);
    }

    public function getOnlyIdAvailabilityPeriods()
    {
        $res = [];
        if(!empty($this->availability_periods)){
            foreach ($this->availability_periods as $availability_period){
                $res[] = $availability_period->getId();
            }
        }
        return $res;
    }

    public function getAvailabilityPeriods()
    {
        return $this->availability_periods ?? [];
    }

    public function getPortions(): array
    {
        return $this->portions;
    }

    public function isCompetenceAssigned($id_competence)
    {
        foreach ($this->required_competences as $competence){
            if($competence->getId() == $id_competence) return true;
        }

        return false;
    }

    public function getRequiredCompetences()
    {
        return $this->required_competences;
    }
}
