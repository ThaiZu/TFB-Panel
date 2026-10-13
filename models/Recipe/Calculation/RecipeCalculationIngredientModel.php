<?php
namespace App\User\Models\Recipe\Calculation;


use App\User\Interfaces\Product\IRecipeElement;
use App\User\Models\AllergenModel;

class RecipeCalculationIngredientModel implements IRecipeElement {
    private array $costDetails = [];
    public function isCostComplete(): bool { return (bool)($this->costDetails['cost_complete'] ?? false); }
    public function getPriceSource(): string { return $this->costDetails['price_source'] ?? (($this->costDetails['cost_complete'] ?? false) ? '' : 'MISSING'); }
    private $id_ingredient;
    private $name;
    private $type;
    private $recipe_quantity;
    private $required_quantity;
    private $calculated_req_price_net;
    private $calculated_req_price_gross;
    private $id_unit;
    private $unit_name;
    private $allergens = [];

    public function __construct(array $data) {
        $this->costDetails = array_intersect_key($data, array_flip(['price_net','price_source','cost_complete','uses_reference_price','missing_materials','known_cost_net','known_cost_gross','quantity_net','waste_percent','quantity_waste','quantity_cost','base_cost_net','waste_cost_net']));
        $this->id_ingredient = $data['ingredient_id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->recipe_quantity = $data['recipe_quantity'] ?? null;
        $this->required_quantity = $data['required_quantity'] ?? null;
        $this->calculated_req_price_net = $data['calculated_req_price_net'] ?? null;
        $this->calculated_req_price_gross = $data['calculated_req_price_gross'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;

        if(is_array($data['allergens'] && isset($data['allergens']) && !empty($data['allergens']))){
            foreach ($data['allergens'] as $item) {
                $object = new AllergenModel($item);
                $this->allergens[] = $object;
            }
        }
    }

    // Gettery
    public function getIdIngredient() {
        return $this->id_ingredient;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getRecipeQuantity(): float
    {
        return $this->recipe_quantity;
    }

    public function getRequiredQuantity() {
        return $this->required_quantity;
    }

    public function getCalculatedReqPriceNet(): ?float
    {
        return $this->calculated_req_price_net;
    }

    public function getCalculatedReqPriceGross(): ?float
    {
        return $this->calculated_req_price_gross;
    }

    public function getIdUnit(): int
    {
        return $this->id_unit;
    }

    public function getUnitName(): string
    {
        return $this->unit_name;
    }

    public function getAllergens(): array
    {
        return $this->allergens;
    }
}
