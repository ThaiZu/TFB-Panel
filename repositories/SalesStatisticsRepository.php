<?php
namespace App\User\Repositories;

use App\User\Models\ProductModel;
use App\User\Core\ApiClient;
use App\User\Models\SalesStatisticsByProductGroupModel;
use App\User\Models\SalesStatisticsDailyComparationModel;
use App\User\Models\SalesStatisticsDailySummaryModel;
use App\User\Models\SalesStatisticsEmployeeModel;
use App\User\Models\SalesStatisticsHourlyDistributionModel;
use App\User\Models\SalesStatisticsMonthlySummaryModel;

class SalesStatisticsRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getByProductGroups($id_shop, $date_from, $date_to, string $grouping = "product") {
        $response = $this->apiClient->get("/shops/$id_shop/statistics/sales/product-category-groups?date_from=$date_from&date_to=$date_to&grouping=$grouping");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SalesStatisticsByProductGroupModel($object);
            }
        }

        return $objects;
    }

    public function getDailyComparison($id_shop, $date) {
        $response = $this->apiClient->get("/shops/$id_shop/statistics/sales/compare-to-last-week/$date");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SalesStatisticsDailyComparationModel($object);
            }
        }

        return $objects;
    }


    public function getEmployeeStats($id_shop, $date) {
        $response = $this->apiClient->get("/shops/$id_shop/statistics/sales/employees/$date");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SalesStatisticsEmployeeModel($object);
            }
        }

        return $objects;
    }


    public function getHourlyDistribution($id_shop, $date) {
        $response = $this->apiClient->get("/shops/$id_shop/statistics/sales/hourly-distribution/$date");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SalesStatisticsHourlyDistributionModel($object);
            }
        }

        return $objects;
    }


    public function getDailySummary($id_shop, $date) {
        $response = $this->apiClient->get("/shops/$id_shop/statistics/daily-summary?date=$date");
        return $response['data'] ? new SalesStatisticsDailySummaryModel($response['data']) : null;
    }

    public function getMonthlySummary($idShop, $from, $to) {
        $response = $this->apiClient->get("/shops/$idShop/statistics/monthly-summary?date_from=$from&date_to=$to");

        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SalesStatisticsMonthlySummaryModel($object);
            }
        }

        return $objects;    }
}