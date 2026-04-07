<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\SalesStatisticsService;
use App\User\Services\ShopService;

class DashboardController extends Controller
{
    public function __construct(
        private SalesStatisticsService $salesStatisticsService,
        private ShopService $shopService
    ) {}

    public function index(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');

        $data['date']    = $date;
        $data['isToday'] = ($date === date('Y-m-d'));
        $data['summary'] = $this->safeFetch(
            [$this->salesStatisticsService, 'getDailySummary'],
            $this->errors,
            $date,
            null
        );
        $data['shop'] = $this->safeFetch(
            [$this->shopService, 'getCurrent'],
            $this->errors,
            [],
            null
        );
        $data['pwa_active_nav'] = 'dashboard';

        $this->view('pwa/dashboard', $data);
    }
}
