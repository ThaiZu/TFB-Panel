<?php
namespace App\User\Controllers\Analysis;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

/**
 * Widok porównawczy target vs realizacja.
 * Iteracja 7.
 */
class EvaluationController extends Controller
{
    private $shopMetricTargetService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->shopMetricTargetService = $serviceFactory->createShopMetricTargetService();
    }

    /**
     * Widok główny.
     * GET /analysis/targets
     */
    public function index()
    {
        if ($screen = ShopDashboardScreen::data('reports', 'pdb_reports', 'objectifs')) { $this->view('shop-dashboard/index', $screen); return; }
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        $evaluation = [];
        if ($shopId > 0) {
            $evaluation = $this->shopMetricTargetService->getEvaluation($shopId, $currentYear, $currentMonth);
        }

        $data['current_year']    = $currentYear;
        $data['current_month']   = $currentMonth;
        $data['evaluation_json'] = json_encode(array_values($evaluation), JSON_UNESCAPED_UNICODE);
        $data['shop_id']         = $shopId;
        $this->view('analysis/evaluation', $data);
    }

    /**
     * Endpoint AJAX — ewaluacja dla wybranego miesiąca/roku.
     * GET /ajax/analysis/targets/evaluation?year=&month=
     */
    public function getEvaluationData()
    {
        $request = Request::createFromGlobals();
        $year    = (int)($request->query->get('year')  ?? date('Y'));
        $month   = (int)($request->query->get('month') ?? date('n'));

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        if ($shopId <= 0) {
            return $this->json(['error' => 'No shop assigned'], 400);
        }

        $evaluation = $this->shopMetricTargetService->getEvaluation($shopId, $year, $month);
        return $this->json(array_values($evaluation));
    }

    /**
     * Endpoint AJAX — miesięczne dane B2B (porównanie YoY).
     * GET /ajax/analysis/b2b/yearly?year=
     */
    public function getB2BYearlyData()
    {
        $request = Request::createFromGlobals();
        $year    = (int)($request->query->get('year') ?? date('Y'));

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        if ($shopId <= 0) {
            return $this->json(['error' => 'No shop assigned'], 400);
        }

        $data = $this->shopMetricTargetService->getB2BYearly($shopId, $year);
        return $this->json($data);
    }
}

