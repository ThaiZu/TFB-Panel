<?php
namespace App\User\Models\Product;

use App\User\Models\PackageMaterialModel;

/**
 * Model dla produktów
 */
class ProductPackageModel {
    private $id;
    private $id_brand;
    private $name;
    private $description;
    private $materials = [];


    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;

        if(isset($data['materials']) && !empty($data['materials'])){
            foreach ($data['materials'] as $item) {
                $object = new PackageMaterialModel($item);
                $this->materials[] = $object;
            }
        }
    }


    public function getId() {
        return $this->id;
    }

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getName() {
        return $this->name;
    }

    public function getDescription() {
        return $this->description;
    }

    public function getMaterials() {
        return $this->materials;
    }

}
