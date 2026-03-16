<?php
namespace App\User\Services\Product;


use App\User\Repositories\Product\CategoryRepository;

class CategoryService {


    public function __construct(
        private CategoryRepository $categoryRepository
    ) {
    }

    public function getById($id_category) {
        return $this->categoryRepository->getById($id_category);
    }

    public function getAll() {
        return $this->categoryRepository->getAll();
    }

    public function getUsed()
    {
        return $this->categoryRepository->getUsed();
    }


}