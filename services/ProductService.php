<?php
namespace App\User\Services;

use App\User\Controllers\Product;
use App\User\Repositories\ProductRepository;


class ProductService {
    private $productRepository;


    public function __construct(ProductRepository $productRepository) {
        $this->productRepository = $productRepository;
    }

    public function getAvailableToSale() {
        return $this->productRepository->getAvailableToSale(\GlobalRegistry::get('user')->getIdShop());
    }

    public function getSortedByNameAvailableToSale(){
        $products = $this->getAvailableToSale();
        usort($products, function ($a, $b) {
            return strcmp($a->getName(), $b->getName());
        });

        return $products;
    }

    public function updateSalePrice($id_product, $data) {
        return $this->productRepository->patchProductAvailableToSale(\GlobalRegistry::get('user')->getIdShop(), $id_product, $data);
    }

    public function updateQuantity($id_product, $data) {
        return $this->productRepository->patchProductAvailableToSale(\GlobalRegistry::get('user')->getIdShop(), $id_product, $data);
    }

    public function getAllergenSummaryDocument()
    {
        return $this->productRepository->getAllergenSummaryDocument();
    }

}