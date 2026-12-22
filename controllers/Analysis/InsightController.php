<?php
namespace App\User\Controllers\Analysis;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/**
 * Widok benchmarku sklepu na tle sieci franczyzowej.
 * Iteracja 9.
 */
class InsightController extends Controller
{
    private $insightService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->insightService = $serviceFactory->createShopInsightService();
    }

    /**
     * Widok główny.
     * GET /analysis/insights
     * Dane ładowane asynchronicznie przez AJAX — kontroler przekazuje tylko konfigurację.
     */
    public function index()
    {
        if ($screen = ShopDashboardScreen::data('reports', 'pdb_reports', 'reseau')) { $this->view('shop-dashboard/index', $screen); return; }
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        $viewData['current_year']  = $currentYear;
        $viewData['current_month'] = $currentMonth;
        $viewData['shop_id']       = $shopId;
        $this->view('analysis/insight', $viewData);
    }

    /**
     * Endpoint AJAX — dane benchmarku dla wybranego okresu.
     * GET /ajax/analysis/insights?year=&month=
     */
    public function getInsightData()
    {
        $request = Request::createFromGlobals();
        $year    = (int)($request->query->get('year')  ?? date('Y'));
        $month   = (int)($request->query->get('month') ?? date('n'));

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        if ($shopId <= 0) {
            return $this->json(['error' => 'No shop assigned'], 400);
        }

        $data = $this->insightService->getInsight($shopId, $year, $month);

        if ($data === null) {
            return $this->json(['error' => 'INSUFFICIENT_DATA'], 422);
        }

        return $this->json($data);
    }
}

