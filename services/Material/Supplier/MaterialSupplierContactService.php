<?php
namespace App\User\Services;


use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\MaterialSupplierContactRepository;
use App\User\Repositories\MaterialSupplierRepository;

class MaterialSupplierContactService {
    private $materialSupplierContactRepository;


    public function __construct(
        MaterialSupplierContactRepository $materialSupplierContactRepository
    ) {
        $this->materialSupplierContactRepository = $materialSupplierContactRepository;
    }

    public function insert($idSupplier, $data) {
        if(empty($data['note'])){
            $data['note'] = '';
        }
        return $this->materialSupplierContactRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $idSupplier, $data);
    }

    public function delete($id_employee) {
        return $this->materialSupplierContactRepository->delete($id_employee);
    }

    public function patch($id, $data){
        return $this->materialSupplierContactRepository->patch($id, $data);
    }

    public function getById($id){
        return $this->materialSupplierContactRepository->getById($id);
    }

    public function getBySupplierForCurrentShop($idSupplier) {
        return $this->materialSupplierContactRepository->getByShopAndSupplier(\GlobalRegistry::get('user')->getIdShop(), $idSupplier);
    }

}