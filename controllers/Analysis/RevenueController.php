<?php
namespace App\User\Controllers\Analysis;
use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
class RevenueController extends Controller
{
    private $salesStatisticsService;
    private $shopMetricTargetService;
    private $globalParamService;
    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->salesStatisticsService  = $serviceFactory->createSalesStatisticsService();
        $this->shopMetricTargetService = $serviceFactory->createShopMetricTargetService();
        $this->globalParamService      = $serviceFactory->createGlobalParamService();
    }
    /**
     * Główny widok dashboardu przychodów.
     */
    public function dashboard()
    {
        if ($screen = ShopDashboardScreen::data('reports', 'pdb_reports', 'efficacite')) { $this->view('shop-dashboard/index', $screen); return; }
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');
        $prevYear     = $currentYear - 1;

        // Pobierz ID sklepu z kontekstu zalogowanego użytkownika
        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        // Targety dla bieżącego miesiąca (SSR — wstępne dane dla JS)
        $targets = [];
        if ($shopId > 0) {
            $targets = $this->shopMetricTargetService->getTargets($shopId, $currentYear, $currentMonth);
        }

        $data['current_year']              = $currentYear;
        $data['prev_year']                 = $prevYear;
        $data['current_year_data']         = '[]';
        $data['prev_year_data']            = '[]';
        $data['targets_json']              = json_encode($targets, JSON_UNESCAPED_UNICODE);
        $data['targets_month']             = $currentMonth;
        $data['targets_year']              = $currentYear;
        $data['shop_id']                   = $shopId;
        $data['b2b_min_transaction_value'] = $this->globalParamService->getFloat('b2b_min_transaction_value', 0.0);
        $this->view('analysis/revenue_dashboard', $data);
    }
    /**
     * Endpoint AJAX — dane miesięczne (bieżący zakres + N-1)
     * POST /ajax/analysis/revenue/monthly-data
     */
    public function getMonthlyData()
    {
        $request  = Request::createFromGlobals();
        $body     = $this->getJson($request);
        $dateFrom = $body['date_from'] ?? null;
        $dateTo   = $body['date_to']   ?? null;
        if (!$dateFrom || !$dateTo) {
            return $this->json(['error' => 'Missing date_from or date_to'], 400);
        }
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
    /**
     * Endpoint AJAX — targety roczne dla sklepu zalogowanego użytkownika.
     * GET /ajax/analysis/revenue/yearly-targets?year={year}
     */
    public function getYearlyTargets()
    {
        $request = Request::createFromGlobals();
        $year    = (int)($request->query->get('year') ?? date('Y'));

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        if ($shopId <= 0) {
            return $this->json(['error' => 'No shop assigned'], 400);
        }

        $targets = $this->shopMetricTargetService->getYearlyTargets($shopId, $year);
        return $this->json($targets);
    }
}
