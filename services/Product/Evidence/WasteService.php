<?php
namespace App\User\Services\Product\Evidence;

use App\User\Repositories\Product\Evidence\WasteRepository;

class WasteService
{

    public function __construct(
        private WasteRepository $wasteRepository
    )
    {
    }

    public function getAll($dateFrom = null, $dateTo = null)
    {
        $dates = $this->adjustDate($dateFrom, $dateTo);
        return $this->wasteRepository->getAll(\GlobalRegistry::get("user")->getIdShop(), $dates['date_from'], $dates['date_to']);
    }

    public function adjustDate($dateFrom, $dateTo)
    {
        //if dateFrom > dateTo swap
        if($dateFrom !== null && $dateTo !== null){
            $dateFromObj = new \DateTime($dateFrom);
            $dateToObj = new \DateTime($dateTo);
            if($dateFromObj > $dateToObj){
                $temp = $dateFrom;
                $dateFrom = $dateTo;
                $dateTo = $temp;
            }
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ];
    }

    public function getGeneralSummaryPDF($dateFrom, $dateTo)
    {
        $dates = $this->adjustDate($dateFrom, $dateTo);
        return $this->wasteRepository->getGeneralSummaryPDF(\GlobalRegistry::get("user")->getIdShop(), $dates['date_from'], $dates['date_to']);
    }

    public function getFullSummaryPDF($dateFrom, $dateTo)
    {
        $dates = $this->adjustDate($dateFrom, $dateTo);
        return $this->wasteRepository->getFullSummaryPDF(\GlobalRegistry::get("user")->getIdShop(), $dates['date_from'], $dates['date_to']);
    }

}