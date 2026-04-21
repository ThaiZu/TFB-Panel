<?php
namespace App\User\Controllers\Analysis;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use Symfony\Component\HttpFoundation\Request;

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
     */
    public function index()
    {
        $currentYear  = (int) date('Y');
        $currentMonth = (int) date('n');

        $user   = \GlobalRegistry::get('user') ?? [];
        $shopId = (int)($user->getIdShop() ?? 0);

        $insightJson    = 'null';
        $insufficientData = false;

        if ($shopId > 0) {
            $data = $this->insightService->getInsight($shopId, $currentYear, $currentMonth);
            if ($data === null) {
                $insufficientData = true;
            } else {
                $insightJson = json_encode($data, JSON_UNESCAPED_UNICODE);
            }
        }

        $viewData['current_year']      = $currentYear;
        $viewData['current_month']     = $currentMonth;
        $viewData['shop_id']           = $shopId;
        $viewData['insight_json']      = $insightJson;
        $viewData['insufficient_data'] = $insufficientData;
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

