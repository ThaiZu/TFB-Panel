<?php
namespace App\User\Services;

use App\User\Controllers\Product;
use App\User\Repositories\ProductRepository;


class ProductService {


    public function __construct(
        private ProductRepository $productRepository
    ) {
    }

    public function getAvailableToSale($options = []) {
        return $this->productRepository->getAvailableToSale(\GlobalRegistry::get('user')->getIdShop(), $options);
    }

    public function getSortedByNameAvailableToSale(array $options = []){
        $products = $this->getAvailableToSale($options);
        usort($products, function ($a, $b) {
            return strcmp($a->getName(), $b->getName());
        });

        return $products;
    }

    public function getSaleStatuses(): array
    {
        $shopId = (int) \GlobalRegistry::get('user')->getIdShop();
        if ($shopId <= 0) {
            return [];
        }

        $statuses = [];
        foreach ($this->productRepository->getSaleDiagnosticSummary($shopId) as $product) {
            if (isset($product['id']) && is_bool($product['available'] ?? null)) {
                $statuses[$product['id']] = $product['available'] ? 'available' : 'unavailable';
            }
        }

        return $statuses;
    }

    public function updateSalesPrice($id_product, $data) {
        return $this->productRepository->updateSalesPrice(\GlobalRegistry::get('user')->getIdShop(), $id_product, $data);
    }

    public function updatePortionSalesPrice($id_product_portion, $data) {
        return $this->productRepository->updatePortionSalesPrice(\GlobalRegistry::get('user')->getIdShop(), $id_product_portion, $data);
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

    public function getEconomics(int $productId, string $gross): array
    {
        return $this->productRepository->getEconomics((int)\GlobalRegistry::get('user')->getIdShop(), $productId, $gross);
    }

    public function getCostBreakdown(int $productId): array
    {
        return $this->productRepository->getCostBreakdown((int) \GlobalRegistry::get('user')->getIdShop(), $productId);
    }

    public function getById($id, bool $manufacturing = false)
    {
        return $this->productRepository->getById(\GlobalRegistry::get('user')->getIdShop() ,$id,$manufacturing);
    }
}
