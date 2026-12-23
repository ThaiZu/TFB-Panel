<?php

namespace App\User\Controllers\Benchmark;


use App\User\Controllers\Controller;
use App\User\Routing\Route;
use App\User\Services\Benchmark\AnalysisService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use Symfony\Component\HttpFoundation\Request;

class AnalysisController extends Controller
{
    public function __construct(
        private AnalysisService $analysisService
    )
    {
    }

    #[Route('GET', '/benchmarks/analysis/my-products')]
    public function myProducts()
    {
        $dateFrom = $_GET['dateFrom'] ?? date('Y-m-d' , strtotime('-30 days'));
        $dateTo = $_GET['dateTo'] ?? date('Y-m-d');
        $data['date_from'] = $dateFrom;
        $data['date_to'] = $dateTo;
        $data['analyse'] = $this->analysisService->getMyProductAnalyse($dateFrom, $dateTo);
        $data['breakdown'] = $this->analysisService->getBreakdownByCompetitorAndProduct($dateFrom, $dateTo);

        $data['drawer'] = ShopDashboardScreen::data('competitors', 'pdb_competition', 'prix');
        $this->view('benchmark/analyse/my_products', $data);
    }

    #[Route('GET', '/benchmarks/analysis/categories')]
    public function categories()
    {

    }

    #[Route('GET', '/benchmarks/analysis/competitors')]
    public function competitorComparison()
    {

    }


}