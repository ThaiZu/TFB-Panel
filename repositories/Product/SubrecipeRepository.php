<?php

namespace App\User\Repositories\Product;

use App\User\Core\ApiClient;
use App\User\Models\Recipe\SubrecipeModel;

class SubrecipeRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function getAll(): array
    {
        $response = $this->apiClient->get('/subrecipes');
        $subrecipes = [];

        foreach ($response['data'] ?? [] as $subrecipe) {
            $subrecipes[] = new SubrecipeModel($subrecipe);
        }

        return $subrecipes;
    }

    public function getTechnicalSheet(int $id): array
    {
        return $this->apiClient->get("/subrecipes/{$id}/technical-sheet", false);
    }
}
