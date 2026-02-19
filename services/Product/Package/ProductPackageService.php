<?php
namespace App\User\Services\Product;


use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\Product\Package\ProductPackageRepository;

class ProductPackageService {

    public function __construct(
        private ProductPackageRepository $productPackageRepository
    ) {}


    public function getById($id){
        $package = $this->productPackageRepository->getById($id);
//        if (empty($package)) {
//            throw new DataNotFoundException(getMessageDirectTranslation("product_package", "no_element_with_specified_id"));
//        }
        return $package;
    }

    public function getAll(){
        $packages = $this->productPackageRepository->getAll();
//        if (empty($packages)) {
//            throw new DataNotFoundException(getMessageDirectTranslation("product_package", "no_available_product_package"));
//        }
        return $packages;
    }

    public function getCalculationByPackage($id)
    {
        $package = $this->productPackageRepository->getCalculation(\GlobalRegistry::get('user')->getIdShop(), $id);
//        if (empty($package)) {
//            throw new DataNotFoundException(getMessageDirectTranslation("product_package", "no_element_with_specified_id"));
//        }
        return $package;
    }

}