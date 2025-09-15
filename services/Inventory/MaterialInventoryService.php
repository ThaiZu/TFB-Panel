<?php

namespace App\User\Services;

use App\User\Repositories\MaterialInventoryRepository;


class MaterialInventoryService
{
    private $inventoryRepository;


    public function __construct(MaterialInventoryRepository $inventoryRepository)
    {
        $this->inventoryRepository = $inventoryRepository;
    }

    public function getStockLevels()
    {
        return $this->inventoryRepository->getStockLevels(\GlobalRegistry::get('user')->getIdShop());
    }

    public function patch($idMaterial, $data)
    {
        return $this->inventoryRepository->patch(\GlobalRegistry::get('user')->getIdShop(), $idMaterial, $data);
    }

    public function eraseInventory()
    {
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->inventoryRepository->eraseInventory(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function getStockLevelsSplittedByCategory()
    {
        $materials = $this->getStockLevels();
        $categories = [];

        usort($materials, function ($a, $b) {
            return strcmp($a->getMaterialName(), $b->getMaterialName());
        });

        foreach ($materials as $material) {
            $category = $material->getIdCategory();
            if (!isset($categories[$category])) {
                $categories[$category] = [
                    "id_category" => $category,
                    "category_name" => $material->getCategoryName(),
                    "materials" => []
                ];
            }
            $categories[$category]['materials'][] = $material;
        }

        usort($categories, function ($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });

        return $categories;
    }

    public function getUniqueCategories($materialsInInventory)
    {
        if (empty($materialsInInventory)) {
            return [];
        }
        $categories = [];
        foreach ($materialsInInventory as $material) {
            $categoryId = $material['id_category'];
            if (!isset($categories[$categoryId])) {
                $categories[$categoryId] = [
                    'id' => $categoryId,
                    'name' => $material['category_name']
                ];
            }
        }

        usort($categories, function ($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return array_values($categories);
    }


}