<?php
namespace App\User\Services;

use App\User\Repositories\MaterialInventoryRepository;


class MaterialInventoryService {
    private $inventoryRepository;


    public function __construct(MaterialInventoryRepository $inventoryRepository) {
        $this->inventoryRepository = $inventoryRepository;
    }

    public function getAll(){
        return $this->inventoryRepository->getAll(\GlobalRegistry::get('user')->getIdShop());
    }

    public function patch($idMaterial, $data){
        return $this->inventoryRepository->patch(\GlobalRegistry::get('user')->getIdShop(), $idMaterial, $data);
    }

    public function eraseInventory(){
        $data['id_employee'] = \GlobalRegistry::get('user')->getId();
        return $this->inventoryRepository->eraseInventory(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function getSplittedByCategory()
    {
        $materials = $this->getAll();
        $categories = [];

        usort($materials, function($a, $b) {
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

        usort($categories, function($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });

        return $categories;
    }
    

}