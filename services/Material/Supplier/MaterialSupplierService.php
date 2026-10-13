<?php
namespace App\User\Services;


use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\MaterialSupplierRepository;

class MaterialSupplierService {
    private $materialSupplierRepository;


    public function __construct(
        MaterialSupplierRepository $materialSupplierRepository
    ) {
        $this->materialSupplierRepository = $materialSupplierRepository;
    }

    public function insert($data) {
        $data['id_brand'] = 1;
        return $this->materialSupplierRepository->insert($data);
    }

    public function lookupVies(string $vatNumber): array
    {
        return $this->materialSupplierRepository->lookupVies($vatNumber);
    }

    public function createOpenForCurrentShop(array $data): array
    {
        return $this->materialSupplierRepository->createOpenForShop(
            \GlobalRegistry::get('user')->getIdShop(),
            $data
        );
    }

    public function delete($id_employee) {
        return $this->materialSupplierRepository->delete($id_employee);
    }

    public function patch($id, $data){
        return $this->materialSupplierRepository->patch($id, $data);
    }

    public function getById($id, $includeDeliveryTerms = false){
        $supplier = $this->materialSupplierRepository->getById($id);
        if (empty($supplier)) {
            throw new DataNotFoundException(getMessageDirectTranslation("material_supplier", "no_element_with_specified_id"));
        }

        if($includeDeliveryTerms && !empty($supplier)) {
                $deliveryTerms = $this->getDeliveryTerms($supplier->getId());
                if (!empty($deliveryTerms)) {
                    $supplier->setLeadTimeHours($deliveryTerms->getLeadTimeHours());
                    $supplier->setDeliveryDayNumbers($deliveryTerms->getDeliveryDayNumbers());
                }
            }

        return $supplier;
    }

    public function getDeliveryTerms($idSupplier){
        return $this->materialSupplierRepository->getDeliveryTerms(\GlobalRegistry::get('user')->getIdShop(), $idSupplier);
    }

    public function getAll(){
        $suppliers = $this->materialSupplierRepository->getAll(\GlobalRegistry::get('user')->getIdShop());
        if (empty($suppliers)) {
            throw new DataNotFoundException(getMessageDirectTranslation("material_supplier", "no_available_suppliers"));
        }
        return $suppliers;
    }

    public function getAllWithDeliveryTerms()
    {
        $suppliers = $this->getAll();
        foreach ($suppliers as &$supplier) {
            $deliveryTerms = $this->getDeliveryTerms($supplier->getId());
            if (!empty($deliveryTerms)) {
                $supplier->setLeadTimeHours($deliveryTerms->getLeadTimeHours());
                $supplier->setDeliveryDayNumbers($deliveryTerms->getDeliveryDayNumbers());
            }
        }
        unset($supplier);
        if (empty($suppliers)) {
            throw new DataNotFoundException(getMessageDirectTranslation("material_supplier", "no_available_suppliers"));
        }
        return $suppliers;
    }

    public function getByMaterial($idMaterial){
        return $this->materialSupplierRepository->getByMaterial(\GlobalRegistry::get('user')->getIdShop(), $idMaterial);
    }


    public function getMaterialsBySupplier($idSupplier)
    {
        $materials = $this->materialSupplierRepository->getMaterialsSuppliedBySupplier($idSupplier);
        if (empty($materials)) {
            throw new DataNotFoundException(getMessageDirectTranslation("material_supplier", "no_materials_for_supplier"));
        }
        return $materials;
    }

    public function assignPack($idSupplier, $idMaterial, $data){
        return $this->materialSupplierRepository->assignPack($idSupplier, $idMaterial, $data);
    }


}
