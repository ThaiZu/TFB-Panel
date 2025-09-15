<?php
namespace App\User\Models;

use App\User\Models\Recipe\RecipeMaterialIngredientModel;
use App\User\Models\Recipe\RecipePreparationStepModel;
use App\User\Models\Recipe\RecipePreparationTypeModel;
use App\User\Models\Recipe\RecipeSubrecipeIngredientModel;

/**
 * Model opakowania materiału
 */
class RecipeModel implements \JsonSerializable
{
    private $id;
    private $name;
    private $id_product;
    private $cost_net;
    private $cost_gross;
    private $materials = [];
    private $subrecipes = [];
    private $preparation_types = [];
    private $preparation_steps = [];
    private $main_photo_path;
    private $photo_1_path;
    private $photo_2_path;
    private $photo_3_path;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->cost_net = $data['cost_net'] ?? null;
        $this->cost_gross = $data['cost_gross'] ?? null;

        $this->id_product = $data['id_product'] ?? null;
        $this->main_photo_path = $data['main_photo_path'] ?? null;
        $this->photo_1_path = $data['photo_1_path'] ?? null;
        $this->photo_2_path = $data['photo_2_path'] ?? null;
        $this->photo_3_path = $data['photo_3_path'] ?? null;

        if(isset($data['materials']) && !empty($data['materials'])){
            foreach ($data['materials'] as $item) {
                $object = new RecipeMaterialIngredientModel($item);
                $this->materials[] = $object;
            }
        }

        if(isset($data['subrecipes']) && !empty($data['subrecipes'])){
            foreach ($data['subrecipes'] as $item) {
                $object = new RecipeSubrecipeIngredientModel($item);
                $this->subrecipes[] = $object;
            }
        }

        if(isset($data['preparation_types']) && !empty($data['preparation_types'])){
            foreach ($data['preparation_types'] as $item) {
                $object = new RecipePreparationTypeModel($item);
                $this->preparation_types[] = $object;
            }
        }

        if(isset($data['preparation_steps']) && !empty($data['preparation_steps'])){
            foreach ($data['preparation_steps'] as $item) {
                $object = new RecipePreparationStepModel($item);
                $this->preparation_steps[] = $object;
            }
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'cost_net' => $this->cost_net,
            'cost_gross' => $this->cost_gross
        ];
    }

    // Gettery

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getCostNet() { return $this->cost_net; }
    public function getCostGross() { return $this->cost_gross; }

    public function getIdProduct() {
        return $this->id_product;
    }

    public function getMaterials() {
        return $this->materials;
    }

    public function getSubrecipes() {
        return $this->subrecipes;
    }

    public function getPreparationTypes() {
        return $this->preparation_types;
    }

    public function getPreparationSteps() {
        return $this->preparation_steps;
    }

    public function getMainPhotoPath() {
        return $this->main_photo_path;
    }

    public function getPhoto1Path() {
        return $this->photo_1_path;
    }

    public function getPhoto2Path() {
        return $this->photo_2_path;
    }

    public function getPhoto3Path() {
        return $this->photo_3_path;
    }

}
