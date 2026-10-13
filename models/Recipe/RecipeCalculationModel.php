<?php
namespace App\User\Models\Recipe;

use App\User\Models\Recipe\Calculation\RecipeCalculationIngredientModel;
use App\User\Models\Recipe\Calculation\RecipeCalculationSubrecipeModel;

/**
 * Model dla produktów
 */
class RecipeCalculationModel {
    private array $costDetails = [];
    public function isCostComplete(): bool { return (bool)($this->costDetails['cost_complete'] ?? false); }
    public function usesReferencePrice(): bool { return (bool)($this->costDetails['uses_reference_price'] ?? false); }
    public function getMissingMaterials(): array { return $this->costDetails['missing_materials'] ?? []; }
    public function getCostStatus(): string { return $this->costDetails['cost_status'] ?? 'UNKNOWN'; }
    private $id;
    private $name;
    private $is_subrecipe;
    private $yield_quantity;
    private $cost_net;
    private $cost_gross;
    private $id_unit;
    private $elements = [];

    public function __construct(array $data) {
        $this->costDetails = array_intersect_key($data, array_flip(['known_cost_net','known_cost_gross','cost_complete','cost_status','uses_reference_price','missing_materials','reference_material_ids']));
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->cost_net = $data['cost_net'] ?? null;
        $this->cost_gross = $data['cost_gross'] ?? null;
        $this->is_subrecipe = $data['is_subrecipe'] ?? null;
        $this->yield_quantity = $data['yield_quantity'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;

        // Obsługa elementów (składników lub podprzepisów)
        if (isset($data['elements']) && is_array($data['elements'])) {
            foreach ($data['elements'] as $element) {
                if ($element['type'] === 'ingredient') {
                    $this->elements[] = new RecipeCalculationIngredientModel($element);
                } else if ($element['type'] === 'sub-recipe') {
                    $this->elements[] = new RecipeCalculationSubrecipeModel($element);
                }
            }
        }
    }

    // Gettery
    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getIsSubrecipe() {
        return $this->is_subrecipe;
    }

    public function getYieldQuantity() {
        return $this->yield_quantity;
    }

    public function getIdUnit() {
        return $this->id_unit;
    }

    public function getCostNet() {
        return $this->cost_net;
    }

    public function getCostGross() {
        return $this->cost_gross;
    }

    public function getElements() {
        return $this->elements;
    }
}
