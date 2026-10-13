<?php
namespace App\User\Services;

use App\User\Repositories\SalesStatisticsRepository;
use App\User\Repositories\ScheduleRepository;


class SalesStatisticsService {
    private $salesStatisticsRepository;


    public function __construct(SalesStatisticsRepository $salesStatisticsRepository) {
        $this->salesStatisticsRepository = $salesStatisticsRepository;
    }
    
    public function getProductGroupsByDate($date, string $grouping = 'product'){
        return $this->salesStatisticsRepository->getByProductGroups(\GlobalRegistry::get('user')->getIdShop(), $date, $date, $grouping);
    }

    public function getMontlhySummary($dateRange)
    {
        return $this->salesStatisticsRepository->getMonthlySummary(\GlobalRegistry::get('user')->getIdShop(), $dateRange['date_from'], $dateRange['date_to']);
    }

    public function getByProductGroupsSplitted($date, string $grouping = 'product')
    {
        $elements = $this->getProductGroupsByDate($date, $grouping);

        if(!$elements || count($elements) == 0){
            return [];
        }

        $result = [];

        foreach ($elements as $element) {
            $groupName = $element->getGroupName();
            $categoryName = $element->getCategoryName();
            $productName = $element->getProductName();
            if ($element->getProductPortionLabel()) {
                $productName .= ' - ' . $element->getProductPortionLabel();
            }
            $soldQty = $element->getSoldQty();
            $soldPortionQuantity = $element->getSoldPortionQuantity();
            $fullProductEquivalent = $element->getFullProductEquivalent();
            $totalEarning = $element->getTotalEarning();
            $totalCost = $element->getTotalCost();
            $totalCostGross = $element->getTotalCostGross();

            // Initialize group if not set
            if (!isset($result[$groupName])) {
                $result[$groupName] = [
                    'group_name' => $groupName,
                    'elements' => [],
                    'sold_qty' => 0,
                    'total_earning' => 0,
                    'total_cost' => 0,
                    'total_cost_gross' => 0,
                    'full_product_equivalent' => 0
                ];
            }

            // Initialize category if not set within the group
            if (!isset($result[$groupName]['elements'][$categoryName])) {
                $result[$groupName]['elements'][$categoryName] = [
                    'category_name' => $categoryName,
                    'elements' => [],
                    'sold_qty' => 0,
                    'total_earning' => 0,
                    'total_cost' => 0,
                    'total_cost_gross' => 0,
                    'full_product_equivalent' => 0
                ];
            }

            // Add product to the category
            $result[$groupName]['elements'][$categoryName]['elements'][] = [
                'product_name' => $productName,
                'sold_qty' => round($soldQty, 2),
                'sold_portion_quantity' => round($soldPortionQuantity, 2),
                'full_product_equivalent' => round($fullProductEquivalent, 2),
                'total_earning' => round($totalEarning, 2),
                'total_cost' => round($totalCost, 2),
                'total_cost_gross' => round($totalCostGross, 2)
            ];

            // Accumulate total sold quantity and earnings for the category
            $result[$groupName]['elements'][$categoryName]['sold_qty'] = round($result[$groupName]['elements'][$categoryName]['sold_qty'] + $soldQty, 2);
            $result[$groupName]['elements'][$categoryName]['total_earning'] = round($result[$groupName]['elements'][$categoryName]['total_earning'] + $totalEarning, 2);
            $result[$groupName]['elements'][$categoryName]['total_cost'] = round($result[$groupName]['elements'][$categoryName]['total_cost'] + $totalCost, 2);
            $result[$groupName]['elements'][$categoryName]['total_cost_gross'] = round($result[$groupName]['elements'][$categoryName]['total_cost_gross'] + $totalCostGross, 2);
            $result[$groupName]['elements'][$categoryName]['full_product_equivalent'] = round($result[$groupName]['elements'][$categoryName]['full_product_equivalent'] + $fullProductEquivalent, 2);

            // Accumulate total sold quantity and earnings for the group
            $result[$groupName]['sold_qty'] = round($result[$groupName]['sold_qty'] + $soldQty, 2);
            $result[$groupName]['total_earning'] = round($result[$groupName]['total_earning'] + $totalEarning, 2);
            $result[$groupName]['total_cost'] = round($result[$groupName]['total_cost'] + $totalCost, 2);
            $result[$groupName]['total_cost_gross'] = round($result[$groupName]['total_cost_gross'] + $totalCostGross, 2);
            $result[$groupName]['full_product_equivalent'] = round($result[$groupName]['full_product_equivalent'] + $fullProductEquivalent, 2);
        }

        // Convert associative arrays to indexed arrays to match desired JSON structure
        $result = array_values(array_map(function($group) {
            $group['elements'] = array_values($group['elements']);
            return $group;
        }, $result));

        return array_values($result);
    }

    public function getDailyComparison($date){
        return $this->salesStatisticsRepository->getDailyComparison(\GlobalRegistry::get('user')->getIdShop(), $date);
    }

    public function getEmployeeStats($date){
        return $this->salesStatisticsRepository->getEmployeeStats(\GlobalRegistry::get('user')->getIdShop(), $date);
    }

    public function getHourlyDistribution($date){
        return $this->salesStatisticsRepository->getHourlyDistribution(\GlobalRegistry::get('user')->getIdShop(), $date);
    }

    public function getDailySummary($date){
        return $this->salesStatisticsRepository->getDailySummary(\GlobalRegistry::get('user')->getIdShop(), $date);
    }


}
