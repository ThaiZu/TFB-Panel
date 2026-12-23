<?php
namespace App\User\Controllers\Analysis;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use Symfony\Component\HttpFoundation\Request;

/**
 * Dedykowany panel analityczny B2B.
 * Iteracja 10.
 */
class B2BController extends Controller
{
    private $b2bDashboardService;
    private $globalParamService;

    public function __construct(ServiceFactory $serviceFactory)
    {
        $this->b2bDashboardService = $serviceFactory->createB2BDashboardService();
        $this->globalParamService  = $serviceFactory->createGlobalParamService();
    }

    /**
     * Widok główny.
     * GET /analysis/b2b
     */
    public function index()
    {
        if ($screen = ShopDashboardScreen::data('clients', 'pdb_clients', 'an')) { $this->view('shop-dashboard/index', $screen); return; }
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        $dashboardJson = 'null';
        if ($shopId > 0) {
            $data = $this->b2bDashboardService->getDashboard($shopId, $currentYear, $currentMonth);
            if ($data !== null) {
                $dashboardJson = json_encode($data, JSON_UNESCAPED_UNICODE);
            }
        }

        $viewData['current_year']              = $currentYear;
        $viewData['current_month']             = $currentMonth;
        $viewData['shop_id']                   = $shopId;
        $viewData['dashboard_json']            = $dashboardJson;
        $viewData['b2b_min_transaction_value'] = $this->globalParamService->getFloat('b2b_min_transaction_value', 0.0);
        $this->view('analysis/b2b_dashboard', $viewData);
    }

    /**
     * Endpoint AJAX.
     * GET /ajax/analysis/b2b/dashboard?year=&month=
     */
    public function getDashboardData()
    {
        $request = Request::createFromGlobals();
        $year    = (int)($request->query->get('year')  ?? date('Y'));
        $month   = (int)($request->query->get('month') ?? date('n'));

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        if ($shopId <= 0) {
            return $this->json(['error' => 'No shop assigned'], 400);
        }

        $data = $this->b2bDashboardService->getDashboard($shopId, $year, $month);
        if ($data === null) {
            return $this->json(['error' => 'NO_DATA'], 422);
        }

        return $this->json($data);
    }
}

