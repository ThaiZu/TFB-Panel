<?php
namespace App\User\Models\OperationalFramework\Structure;

use JsonSerializable;

class SectionModel implements JsonSerializable {

    private $id;
    private $name;
    private $description;
    private $categories = [];

    public function __construct(array $data) {
        $this->id = $data['id'];
        $this->name = $data['name'];
        $this->description = $data['description'] ?? null;

        if (isset($data['categories']) && is_array($data['categories'])) {
            foreach ($data['categories'] as $categoryData) {
                $this->categories[] = new CategoryModel($categoryData);
            }
        }
    }

    public function getId() {
        return $this->id;
    }
    public function getName() {
        return $this->name;
    }
    public function getDescription() {
        return $this->description;
    }

    public function getCategories() {
        return $this->categories;
    }

    public function appendCategory(CategoryModel $category)
    {
        $this->categories[] = $category;
    }

    public function setCategories(array $categories)
    {
        $this->categories = $categories;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->getId(),
            'name' => $this->getName(),
            'description' => $this->getDescription(),
            'categories' => $this->getCategories(),
        ];
    }
}