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

    public function updateSalesPrice($id_product, $data) {
        return $this->productRepository->updateSalesPrice(\GlobalRegistry::get('user')->getIdShop(), $id_product, $data);
    }

    public function updateQuantity($id_product, $data) {
        return $this->productRepository->updateInventory(\GlobalRegistry::get('user')->getIdShop(), $id_product, $data);
    }

    public function getAllergenSummaryDocument()
    {
        return $this->productRepository->getAllergenSummaryDocument();
    }

    public function getProductCardDocument($id)
    {
        return $this->productRepository->getProductCardDocument($id);
    }

    public function getUniqueCategories($products)
    {
        $categories = [];
        foreach ($products as $product) {
            $categoryId = $product->getIdCategory();
            if (!isset($categories[$categoryId])) {
                $categories[$categoryId] = [
                    'id' => $categoryId,
                    'name' => $product->getCategoryName()
                ];
            }
        }
        return array_values($categories);
    }

    public function getPriceList($data)
    {
        return $this->productRepository->getPriceList(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function getById($id)
    {
        return $this->productRepository->getById(\GlobalRegistry::get('user')->getIdShop() ,$id);
    }
}