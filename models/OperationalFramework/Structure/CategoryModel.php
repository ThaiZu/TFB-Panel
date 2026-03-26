<?php
namespace App\User\Models\OperationalFramework\Structure;

use JsonSerializable;

class CategoryModel implements JsonSerializable {

    private $id;
    private $base_name;
    private $name;
    private $base_description;
    private $description;
    private $section_id;
    private $subcategories = [];

    public function __construct(array $data) {
        $this->id = $data['id'];
        $this->base_name = $data['base_name'];
        $this->name = $data['name'];
        $this->base_description = $data['base_description'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->section_id = $data['section_id'] ?? null;

        if (isset($data['subcategories']) && is_array($data['subcategories'])) {
            foreach ($data['subcategories'] as $subcategoryData) {
                $this->subcategories[] = new SubcategoryModel($subcategoryData);
            }
        }
    }

    public function getId() {
        return $this->id;
    }
    public function getBaseName() {
        return $this->base_name;
    }
    public function getName() {
        return $this->name;
    }
    public function getBaseDescription() {
        return $this->base_description;
    }
    public function getDescription() {
        return $this->description;
    }
    public function getSectionId() {
        return $this->section_id;
    }
    public function getSubcategories() {
        return $this->subcategories;
    }

    public function mapSubcategoriesToIdAsKey()
    {
        if(empty($this->subcategories)) {
            return;
        }
        $mapped = [];
        foreach($this->subcategories as $subcategory) {
            $mapped[$subcategory->getId()] = $subcategory;
        }

        $this->subcategories = $mapped;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->getId(),
            'base_name' => $this->getBaseName(),
            'name' => $this->getName(),
            'base_description' => $this->getBaseDescription(),
            'description' => $this->getDescription(),
            'section_id' => $this->getSectionId(),
            'subcategories' => $this->getSubcategories(),
        ];
    }
}