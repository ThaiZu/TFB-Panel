<?php

namespace App\User\Services\Product;

use App\User\Repositories\Product\SubrecipeRepository;

class SubrecipeService
{
    public function __construct(private SubrecipeRepository $subrecipeRepository)
    {
    }

    public function getAll(): array
    {
        return $this->subrecipeRepository->getAll();
    }

    public function getTechnicalSheet(int $id): array
    {
        return $this->subrecipeRepository->getTechnicalSheet($id);
    }
}
