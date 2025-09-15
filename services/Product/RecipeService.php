<?php
namespace App\User\Services;


use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\recipeRepository;

class RecipeService {
    private $recipeRepository;


    public function __construct(
        RecipeRepository $recipeRepository
    ) {
        $this->recipeRepository = $recipeRepository;
    }

    public function getWithPrice(){
        return $this->recipeRepository->getWithPrice(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getAll(){
        return $this->recipeRepository->getAll();
    }

    public function recalculateAll(){
        return $this->recipeRepository->recalculateAll(\GlobalRegistry::get('user')->getIdShop());
    }

        public function getCalculationByRecipe($idRecipe) {
        return $this->recipeRepository->getCalculationByRecipe(\GlobalRegistry::get('user')->getIdShop(), $idRecipe);
    }

    public function getById($id) {
        $recipe = $this->recipeRepository->getById($id);
        if (empty($recipe)) {
            throw new DataNotFoundException(getMessageDirectTranslation("recipe", "no_element_with_specified_id"));
        }
        return $recipe;
    }



}