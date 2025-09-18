<?php
namespace App\User\Models\Recipe\Calculation;


use App\User\Interfaces\Product\IRecipeElement;

class RecipeCalculationSubrecipeModel implements IRecipeElement {
    private $recipe_id;
    private $name;
    private $type;
    private $recipe_quantity;
    private $yield_quantity;
    private $id_unit;
    private $unit_name;
    private $elements = [];
    private $calculated_req_price_net;
    private $calculated_req_price_gross;
    private $allergens = [];

    public function __construct(array $data) {
        $this->recipe_id = $data['recipe_id'] ?? null;
        $this->name = $data['name'] ?? "";
        $this->type = $data['type'] ?? "";
        $this->recipe_quantity = $data['recipe_quantity'] ?? 0;
        $this->yield_quantity = $data['yield_quantity'] ?? 0;
        $this->id_unit = $data['id_unit'] ?? 0;
        $this->unit_name = $data['unit_name'] ?? "";
        $this->calculated_req_price_net = $data['calculated_req_price_net'] ?? 0;
        $this->calculated_req_price_gross = $data['calculated_req_price_gross'] ?? 0;
        $this->allergens = $data['allergens'] ?? [];

        // Obsługa zagnieżdżonych składników
        if (isset($data['elements']) && is_array($data['elements'])) {
            foreach ($data['elements'] as $element) {
                if ($element['type'] === 'ingredient') {
                    $this->elements[] = new RecipeCalculationIngredientModel($element);
                } else if ($element['type'] === 'sub-recipe') {
                    $this->elements[] = new RecipeCalculationSubrecipeModel($element); // Rekurencja dla podprzepisów
                }
            }
        }
    }

    // Gettery
    public function getRecipeId() {
        return $this->recipe_id;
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

    public function getYieldQuantity() {
        return $this->yield_quantity;
    }

    public function getIdUnit(): int
    {
        return $this->id_unit;
    }

    public function getUnitName(): string
    {
        return $this->unit_name;
    }

    public function getElements() {
        return $this->elements;
    }


    public function getAllergens(): array
    {
        return $this->allergens;
    }

    public function getCalculatedReqPriceNet(): float
    {
        return $this->calculated_req_price_net;
    }

    public function getCalculatedReqPriceGross(): float
    {
        return $this->calculated_req_price_gross;
    }
}
