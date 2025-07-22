<?php

namespace App\User\Controllers\Product;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class RecipeController extends Controller
{
    private $recipeService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->recipeService = $serviceFactory->createRecipeService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage()
    {
        $data['recipes'] = $this->recipeService->getWithPrice();

        $this->view("product/recipe/manage", $data);
    }

    public function recalculateRecipes()
    {
        $response = $this->recipeService->recalculateAll();
        return $this->json($response, $response['code']);
    }
}