<?php

namespace App\User\Core;

use App\User\Repositories\MaterialPackRepository;
use App\User\Repositories\MaterialStocktakingRepository;

class MaterialPackService
{
    private $materialPackRepository;

    public function __construct(MaterialPackRepository $materialPackRepository) {
        $this->materialPackRepository = $materialPackRepository;
    }

    public function getByShopAndSupplierAndMaterialWithPrice($idSupplier, $idMaterial)
    {
        return $this->materialPackRepository->getByShopAndSupplierAndMaterialWithPrice(\GlobalRegistry::get('user')->getIdShop() ,$idSupplier, $idMaterial);
    }

    public function getBySupplierAndMaterial($idSupplier, $idMaterial)
    {
        return $this->materialPackRepository->getBySupplierAndMaterial($idSupplier, $idMaterial);
    }

    public function getPacksPossibleToSaleInShopByMaterial($idMaterial)
    {
        return $this->materialPackRepository->getPacksPossibleToSaleInShopByMaterial(\GlobalRegistry::get('user')->getIdShop(), $idMaterial);
    }

    public function updatePrice($idSupplier, $idPackaging, $data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        $data['id_supplier'] = $idSupplier;
        $data['id_packaging'] = $idPackaging;

        return $this->materialPackRepository->updatePrice($idPackaging, $data);
    }

    public function newPack($data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();

        return $this->materialPackRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function editPackSupplierConnection($idSupplier, $idPack, $data)
    {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();

        return $this->materialPackRepository->updatePackSupplier(\GlobalRegistry::get('user')->getIdShop(), $idSupplier, $idPack, $data);
    }


}