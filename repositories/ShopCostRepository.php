<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use ShopCostModel;

class ShopCostRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getCostsForMonthYear($id_shop, $month_year)
    {
        $response = $this->apiClient->get("/shops/$id_shop/costs?period=$month_year");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new ShopCostModel($obj);
            }
        }

        return $objects;
    }

    public function insert($id_shop, $data)
    {
        return $this->apiClient->post("/shops/$id_shop/costs", $data);
    }

    public function update($id, $data)
    {
        return $this->apiClient->patch("/shops/costs/{$id}", $data);
    }

    public function delete($id)
    {
        return $this->apiClient->delete("/shops/costs/{$id}");
    }

    public function copyFromPreviousMonth($id_shop, $targetPeriod)
    {
        return $this->apiClient->post("/shops/$id_shop/costs/copy", ['target_period' => $targetPeriod]);
    }

}