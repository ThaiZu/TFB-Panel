<?php
namespace App\User\Services;

use App\User\Repositories\MaterialRepository;


class MaterialService {

    public function __construct(
        private MaterialRepository $materialRepository
    ) {
    }

    public function getAll(){
        $materials = $this->materialRepository->getAll(['avg_price']);

        usort($materials, function ($a, $b) {
            return strcmp($a->getName(), $b->getName());
        });

        return $materials;
    }

    public function getByShop()
    {
        $materials = $this->materialRepository->getByShop(\GlobalRegistry::get('user')->getIdShop());

        usort($materials, function ($a, $b) {
            return strcmp($a->getName(), $b->getName());
        });

        return $materials;
    }

    public function getById($id){
        return $this->materialRepository->getById($id);
    }

    public function getMaterialsToOrderBySupplier($idSupplier, $date){
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->materialRepository->getMaterialsToOrderBySupplier($idSupplier, $idShop, $date);
    }

    public function groupMaterialsByCategory($materials)
    {
        $groupedMaterials = [];

        foreach ($materials as $material) {
            $category = $material->getIdCategory();

            if (!isset($groupedMaterials[$category])) {
                $groupedMaterials[$category]['id_category'] = $category;
                $groupedMaterials[$category]['category_name'] = $material->getCategoryName();
                $groupedMaterials[$category]['materials'] = [];
            }

            $groupedMaterials[$category]['materials'][] = $material;
        }

        usort($groupedMaterials, function ($a, $b) {
            return strcmp($a['category_name'], $b['category_name']);
        });

        return $groupedMaterials;
    }

    public function getPackOptionsForAll()
    {
        return $this->materialRepository->getPackOptionsForAll();
    }
}