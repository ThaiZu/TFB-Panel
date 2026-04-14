<?php
namespace App\User\Controllers\Analysis;
use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
class RevenueController extends Controller
{
    private $salesStatisticsService;
    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->salesStatisticsService = $serviceFactory->createSalesStatisticsService();
    }
    /**
     * Główny widok dashboardu przychodów.
     * Ładuje dane bieżącego roku i poprzedniego jako JSON do Twiga,
     * by wyrenderować dashboard bez dodatkowych wywołań AJAX przy starcie.
     */
    public function dashboard()
    {
        $currentYear = (int) date('Y');
        $prevYear    = $currentYear - 1;
        $currentYearData = $this->salesStatisticsService->getMontlhySummary([
            'date_from' => "$currentYear-01",
            'date_to'   => "$currentYear-12",
        ]);
        $prevYearData = $this->salesStatisticsService->getMontlhySummary([
            'date_from' => "$prevYear-01",
            'date_to'   => "$prevYear-12",
        ]);
        $data['current_year']      = $currentYear;
        $data['prev_year']         = $prevYear;
        $data['current_year_data'] = json_encode($currentYearData);
        $data['prev_year_data']    = json_encode($prevYearData);
        $this->view('analysis/revenue_dashboard', $data);
    }
    /**
     * Endpoint AJAX — zwraca dane miesięczne dla wybranego zakresu dat
     * oraz dla odpowiadającego okresu rok wcześniej (N-1).
     *
     * POST /ajax/analysis/revenue/monthly-data
     * Body: { date_from: "YYYY-MM", date_to: "YYYY-MM" }
     */
    public function getMonthlyData()
    {
        $request = Request::createFromGlobals();
        $body    = $this->getJson($request);
        $dateFrom = $body['date_from'] ?? null;
        $dateTo   = $body['date_to']   ?? null;
        if (!$dateFrom || !$dateTo) {
            return $this->json(['error' => 'Missing date_from or date_to'], 400);
        }
        // Oblicz zakres N-1 (rok wcześniej)
        $dateFromPrev = date('Y-m', strtotime("$dateFrom-01 -1 year"));
        $dateToPrev   = date('Y-m', strtotime("$dateTo-01 -1 year"));
        $current  = $this->salesStatisticsService->getMontlhySummary([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ]);
        $previous = $this->salesStatisticsService->getMontlhySummary([
            'date_from' => $dateFromPrev,
            'date_to'   => $dateToPrev,
        ]);
        return $this->json([
            'current'  => $current,
            'previous' => $previous,
        ]);
    }
}
