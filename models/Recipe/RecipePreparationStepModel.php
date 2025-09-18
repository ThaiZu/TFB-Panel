<?php
namespace App\User\Models\Recipe;

use JsonSerializable;

/**
 * Model dla produktów
 */
class RecipePreparationStepModel implements JsonSerializable{
    private $id;
    private $step_number;
    private $step_description;

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->step_number = $data['step_number'] ?? null;
        $this->step_description = $data['step_description'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'step_number' => $this->step_number,
            'step_description' => $this->step_description
        ];
    }

    // Gettery

    public function getId() {
        return $this->id;
    }

    public function getStepNumber() {
        return $this->step_number;
    }

    public function getStepDescription() {
        return $this->step_description;
    }

}
