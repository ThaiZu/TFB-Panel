<?php

namespace App\User\Services;

use App\User\Repositories\ProductionPlanningRepository;

class ProductionPlanningService
{
    public function __construct(
        private ProductionPlanningRepository $productionPlanningRepository
    ) {
    }

    public function getOverview(string $dateFrom, string $dateTo, array $weekDays = [], bool $useDayparts = true): array
    {
        $dates = $this->normalizeDateRange($dateFrom, $dateTo);
        $selectedWeekDays = $this->normalizeWeekDays($weekDays);

        return $this->productionPlanningRepository->getOverview(
            \GlobalRegistry::get("user")->getIdShop(),
            $dates["date_from"],
            $dates["date_to"],
            $selectedWeekDays,
            $useDayparts
        );
    }

    private function normalizeDateRange(string $dateFrom, string $dateTo): array
    {
        $dateFromObj = new \DateTime($dateFrom);
        $dateToObj = new \DateTime($dateTo);

        if ($dateFromObj > $dateToObj) {
            [$dateFromObj, $dateToObj] = [$dateToObj, $dateFromObj];
        }

        return [
            "date_from" => $dateFromObj->format("Y-m-d"),
            "date_to" => $dateToObj->format("Y-m-d"),
        ];
    }

    private function normalizeWeekDays(array $weekDays): array
    {
        $normalized = [];

        foreach ($weekDays as $day) {
            $day = (int)$day;
            if ($day >= 1 && $day <= 7) {
                $normalized[$day] = $day;
            }
        }

        ksort($normalized);

        return array_values($normalized);
    }

    public function getRawPlanogramCSV($dateFrom, $dateTo)
    {
        return $this->productionPlanningRepository->getRawPlanogramCSV(\GlobalRegistry::get("user")->getIdShop(), $dateFrom, $dateTo);
    }
}
