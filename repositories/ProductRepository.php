<?php
namespace App\User\Repositories;

use App\User\Models\ProductModel;
use App\User\Core\ApiClient;

class ProductRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAvailableToSale($id_shop, $options) {
        $params = [];

        if (isset($options['include']) && $options['include']) {
            $params[] = "include=" . implode(",", $options['include']);
        }

        if (isset($options['period'])) {
            $params[] = "period=" . $options['period'];
        }
        if (isset($options['date'])) {
            $params[] = "date=" . $options['date'];
        }

        $queryStr = $params ? "?" . implode("&", $params) : "";

        $response = $this->apiClient->get("/shops/$id_shop/products/available$queryStr");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new ProductModel($object);
            }
        }

        return $objects;
    }

    public function getSaleDiagnosticSummary(int $shopId): array
    {
        $response = $this->apiClient->get("/shops/$shopId/products/sale-diagnostics");

        return !empty($response['success']) && is_array($response['data']['products'] ?? null)
            ? $response['data']['products']
            : [];
    }

    public function updateSalesPrice($id_shop, $id_product, $data) {
        $response=$this->apiClient->patch("/shops/{$id_shop}/products/{$id_product}/price", $data);
        if (!empty($response['success'])) {
            $read=$this->apiClient->get("/shops/{$id_shop}/products/{$id_product}?include=economics");
            $response['data']=$read['data']??null;
        }
        return $response;
    }

    public function updatePortionSalesPrice($id_shop, $id_product_portion, $data) {
        return $this->apiClient->patch("/shops/{$id_shop}/product-portions/{$id_product_portion}/price", $data);
    }

    public function updateInventory($id_shop, $id_product, $data) {
        return $this->apiClient->patch("/shops/{$id_shop}/products/{$id_product}/inventory", $data);
    }

    public function getAllergenSummaryDocument()
    {
        return $this->apiClient->get("/products/allergens/document", false);
    }

    public function getProductCardDocument($id)
    {
        return $this->apiClient->get("/products/$id/technical-sheet", false);
    }

    public function getPriceList($idShop, $data)
    {
        $lang = $data['lang_code'] ?? 'fr';
        $type = $data['type'] ?? 'b2b';

        if(isset($data['date']) && $data['date'] != null && $data['date'] != ""){
            $date = "&date=" . $data['date'];
        } else {
            $date = "";
        }
        return $this->apiClient->get("/shops/{$idShop}/products/price-list/document?lang_code={$lang}{$date}&type={$type}&category_ids=" . implode(",", $data['category_ids']), false);
    }

    public function getEconomics(int $shopId, int $productId, string $gross): array
    {
        $response = $this->apiClient->get("/shops/$shopId/products/$productId?include=economics&sale_price_gross=" . rawurlencode($gross));
        return $response['data']['economics'] ?? [];
    }

    public function getCostBreakdown(int $shopId, int $productId): array
    {
        return $this->apiClient->get("/shops/$shopId/products/$productId/cost-breakdown");
    }

    public function composition(int $shop, int $product, ?array $body): array
    {
        return $this->apiClient->exchange($body === null ? 'GET' : 'PUT',
            "/panel/shops/$shop/products/$product/composition", $body);
    }

    public function getById($idShop, $id, bool $manufacturing = false)
    {
        $response = $this->apiClient->get("/shops/$idShop/products/{$id}".($manufacturing ? "?include=manufacturing_cost" : ""));
        return $response['data'] ? new ProductModel($response['data']) : null;
    }
}
