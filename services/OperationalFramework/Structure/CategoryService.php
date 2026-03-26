<?php
namespace App\User\Services\OperationalFramework\Structure;


class CategoryService
{

    public function __construct(
        private CategoryRepository $categoryRepository
    )
    {
    }

    public function getAll(array $include = [])
    {
        return $this->categoryRepository->getAll($include);
    }

    public function getById(int $id, array $include = [])
    {
        return $this->categoryRepository->getById($id, $include);
    }

    public function groupBySections($sections, $categories)
    {
        $groupedCategories = [];
        foreach ($sections as $section) {
            $groupedCategories[$section->getId()] = [
                'section' => $section,
                'categories' => []
            ];
        }


        /**@var \App\User\Models\OperationalFramework\Structure\CategoryModel $category */
        foreach ($categories as $category) {
            $sectionId = $category->getSectionId();
            if (isset($groupedCategories[$sectionId])) {
                $groupedCategories[$sectionId]['categories'][] = $category;
            }
        }

        return array_values($groupedCategories);
    }
}