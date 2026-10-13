<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class MaterialModel implements \JsonSerializable{
    private $id_brand;
    private $id;
    private $name;
    private $id_category;
    private $id_unit;
    private $tax_val_perc;
    private $unit_name;
    private $category_name;
    private $is_part_of_package;
    private $waste_amount;
    private $base_unit_price_net;
    private $suggested_base_unit_price_net;
    private $base_unit_price_gross;
    private $suggested_base_unit_price_gross;
    private $vat_rate;
    private $integrated_supplier = false;
    private $source_type;
    private $recipe_names;
    private $subrecipe_names;


    private $allergens = [];

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->id_category = $data['id_category'] ?? null;
        $this->id_unit = $data['id_unit'] ?? null;
        $this->tax_val_perc = $data['tax_val_perc'] ?? null;
        $this->unit_name = $data['unit_name'] ?? null;
        $this->category_name = $data['category_name'] ?? null;
        $this->is_part_of_package = (int)(($data['material_type'] ?? 'RAW') === 'PACKAGING');
        $this->waste_amount = $data['waste_amount'] ?? null;
        $this->base_unit_price_net = $data['base_unit_price_net'] ?? null;
        $this->suggested_base_unit_price_net = $data['suggested_base_unit_price_net'] ?? null;
        $this->base_unit_price_gross = $data['base_unit_price_gross'] ?? null;
        $this->suggested_base_unit_price_gross = $data['suggested_base_unit_price_gross'] ?? null;
        $this->vat_rate = $data['vat_rate'] ?? null;
        $this->integrated_supplier = $data['integrated_supplier'] ?? false;
        $this->source_type = $data['source_type'] ?? null;
        $this->recipe_names = $data['recipe_names'] ?? '';
        $this->subrecipe_names = $data['subrecipe_names'] ?? '';

        if(isset($data['allergens']) && !empty($data['allergens'])){
            $allergenRows = is_array($data['allergens'])
                ? $data['allergens']
                : array_map(fn($name) => ['name' => trim($name)], explode(',', (string)$data['allergens']));

            foreach ($allergenRows as $item) {
                $object = new AllergenModel($item);
                $this->allergens[] = $object;
            }
        }
    }

    public function jsonSerialize(): mixed {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'name' => $this->name,
            'id_category' => $this->id_category,
            'id_unit' => $this->id_unit,
            'tax_val_perc' => $this->tax_val_perc,
            'unit_name' => $this->unit_name,
            'category_name' => $this->category_name,
            'is_part_of_package' => $this->is_part_of_package,
            'allergens' => $this->allergens,
            'waste_amount' => $this->waste_amount,
            'base_unit_price_net' => $this->base_unit_price_net,
            'suggested_base_unit_price_net' => $this->suggested_base_unit_price_net,
            'base_unit_price_gross' => $this->base_unit_price_gross,
            'suggested_base_unit_price_gross' => $this->suggested_base_unit_price_gross,
            'vat_rate' => $this->vat_rate,
            'source_type' => $this->source_type,
            'centrally_supplied' => $this->integrated_supplier,
            'recipe_names' => $this->recipe_names,
            'subrecipe_names' => $this->subrecipe_names,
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

    public function getIdUnit() {
        return $this->id_unit;
    }

    public function getTaxValPerc() {
        return $this->tax_val_perc;
    }

    public function getUnitName() {
        return $this->unit_name;
    }

    public function getCategoryName() {
        return $this->category_name;
    }

    public function getAllergens() {
        return $this->allergens;
    }

    public function getIsPartOfPackage() {
        return $this->is_part_of_package;
    }

    public function getWasteAmount() {
        return $this->waste_amount;
    }


    public function getBaseUnitPriceNet() {
        return $this->base_unit_price_net;
    }


    public function getSuggestedBaseUnitPriceNet() {
        return $this->suggested_base_unit_price_net;
    }


    public function getBaseUnitPriceGross() {
        return $this->base_unit_price_gross;
    }


    public function getSuggestedBaseUnitPriceGross() {
        return $this->suggested_base_unit_price_gross;
    }


    public function getBaseUnitPriceNetFormatted($decimals) {
        return number_format($this->base_unit_price_net, $decimals, ',');
    }


    public function getSuggestedBaseUnitPriceNetFormatted($decimals) {
        return number_format($this->suggested_base_unit_price_net, $decimals, ',');
    }


    public function getBaseUnitPriceGrossFormatted($decimals) {
        return number_format($this->base_unit_price_gross, $decimals, ',');
    }


    public function getSuggestedBaseUnitPriceGrossFormatted($decimals) {
        return number_format($this->suggested_base_unit_price_gross, $decimals, ',');
    }


    public function getVatRate() {
        return $this->vat_rate;
    }

    public function isCentrallySupplied() {
        return $this->integrated_supplier;
    }

    public function getSourceType() { return $this->source_type; }

    public function getAllergenNames(): string
    {
        if (empty($this->allergens)) {
            return '';
        }

        $names = [];
        foreach ($this->allergens as $allergen) {
            if (method_exists($allergen, 'getName')) {
                $names[] = $allergen->getName();
            } elseif (method_exists($allergen, 'getCode')) {
                $names[] = $allergen->getCode();
            }
        }

        return implode(', ', array_filter($names));
    }

    public function getRecipeNames(): string { return $this->recipe_names ?? ''; }

    public function getSubrecipeNames(): string { return $this->subrecipe_names ?? ''; }


    public function isAllergenAssigned($id_material)
    {
        foreach ($this->allergens as $allergen){
            if($allergen->getId() == $id_material) return true;
        }

        return false;
    }
}
