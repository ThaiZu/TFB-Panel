<?php
namespace App\User\Services\Benchmark;

use App\User\Repositories\Benchmark\AnalyseRepository;
use App\User\Repositories\Benchmark\CompetitorRepository;

class AnalysisService
{

    public function __construct(
        private AnalyseRepository $analyseRepository
    )
    { }

    public function getMyProductAnalyse($dateFrom, $dateTo)
    {
        return $this->analyseRepository->getMyProductAnalyse(\GlobalRegistry::get('user')->getIdShop(), $dateFrom, $dateTo);
    }

    public function getBreakdownByCompetitorAndProduct($dateFrom, $dateTo)
    {
        return $this->analyseRepository->getBreakdownByCompetitorAndProduct(\GlobalRegistry::get('user')->getIdShop(), $dateFrom, $dateTo);
    }


}
