<?php
namespace App\User\Services\OperationalFramework\Structure;



use App\User\Models\OperationalFramework\Structure\CategoryModel;
use App\User\Models\OperationalFramework\Structure\SectionModel;

class SectionService
{

    public function __construct(
        private SectionRepository $sectionRepository
    )
    {
    }

    public function getAll()
    {
        return $this->sectionRepository->getAll();
    }

    public function getById(int $id, array $include = [])
    {
        return $this->sectionRepository->getById($id, $include);
    }

    public function groupCategoriesWithSubcategories($sections, $categories)
    {
        $sectionsMap = [];

        /* @var $section SectionModel */
        foreach ($sections as $section) {
            $sectionCategories = array_filter($categories, function ($category) use ($section) {
                return $category->getSectionId() === $section->getId();
            });

            $categoriesMap = [];

            /* @var $category CategoryModel */
            foreach ($sectionCategories as $category) {
                $category->mapSubcategoriesToIdAsKey(); // OK
                $categoriesMap[$category->getId()] = $category;
            }

            $section->setCategories($categoriesMap);

            $sectionsMap[$section->getId()] = $section;

        }

        return $sectionsMap;
    }
}