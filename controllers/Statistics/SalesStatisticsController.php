<?php
declare(strict_types=1);
namespace App\User\Controllers\Statistics;

use App\User\Controllers\Controller;
use App\User\Core\ServiceFactory;
use App\User\Services\SalesStatisticsService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;

class SalesStatisticsController extends Controller
{
    private SalesStatisticsService $statistics;
    public function __construct(ServiceFactory $factory) { $this->statistics = $factory->createSalesStatisticsService(); }

    public function legacy(): RedirectResponse
    {
        $query = $_GET;
        unset($query['url']); // Internal rewrite parameter must not redirect back to the MVC route.
        return new RedirectResponse(ROOT . '/statistics/sales' . ($query ? '?' . http_build_query($query) : ''), 302);
    }

    public function index()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!$this->validDate($date)) return $this->invalid();
        if ($screen = ShopDashboardScreen::data('figures', 'pdb_ops', 'ops')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->view('statistic/sales', ['action'=>null, 'selected_date'=>$date, 'dashboard_version'=>substr(hash('sha256', hash_file('sha256', __DIR__.'/../../public/assets/js/statistic/sales-dashboard.js').hash_file('sha256', __DIR__.'/../../public/assets/js/statistic/cost-warnings.js').hash_file('sha256', __DIR__.'/../../public/assets/css/statistic/sales-dashboard.css')), 0, 12)]);
    }

    public function products(string $date): JsonResponse
    {
        if (!$this->validDate($date)) return $this->invalid();
        $grouping = $_GET['grouping'] ?? 'product';
        if (!in_array($grouping, ['product', 'portion'], true)) return $this->invalid();
        return $this->dataResponse($this->statistics->getByProductGroupsSplitted($date, $grouping));
    }
    public function comparison(string $date): JsonResponse
    {
        if (!$this->validDate($date)) return $this->invalid();
        return $this->dataResponse($this->statistics->getDailyComparison($date));
    }
    public function employees(string $date): JsonResponse
    {
        if (!$this->validDate($date)) return $this->invalid();
        return $this->dataResponse($this->statistics->getEmployeeStats($date));
    }
    public function hourly(string $date): JsonResponse
    {
        if (!$this->validDate($date)) return $this->invalid();
        return $this->dataResponse($this->statistics->getHourlyDistribution($date));
    }
    public function summary(string $date): JsonResponse
    {
        if (!$this->validDate($date)) return $this->invalid();
        $previous = (new \DateTimeImmutable($date))->modify('-1 week')->format('Y-m-d');
        return $this->dataResponse([$this->statistics->getDailySummary($previous), $this->statistics->getDailySummary($date)]);
    }
    private function validDate(mixed $value): bool
    {
        if (!is_string($value)) return false;
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
    private function invalid(): JsonResponse { return $this->dataResponse(['error'=>'INVALID_STATISTICS_FILTER'], 422); }
    private function dataResponse(mixed $data, int $status = 200): JsonResponse
    {
        return new JsonResponse($data, $status, ['Cache-Control'=>'private, no-store']);
    }
}
