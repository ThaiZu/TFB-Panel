<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\SalesStatisticsService;
use App\User\Services\ShopService;
use App\User\Services\MaterialInventoryService;
use App\User\Services\ShopDashboard\ShopDashboardScreen;

class DashboardController extends Controller
{
    public function __construct(
        private SalesStatisticsService  $salesStatisticsService,
        private ShopService             $shopService,
        private MaterialInventoryService $materialInventoryService
    ) {}

    public function index(): void
    {
        if ($screen = ShopDashboardScreen::data('phone', 'pdb_ops', ShopDashboardScreen::phonePage($_GET['onglet'] ?? null))) { $this->view('shop-dashboard/index', $screen); return; }
        $date = $this->request['date'] ?? date('Y-m-d');

        $data['date']           = $date;
        $data['shop']           = $this->safeFetch([$this->shopService, 'getCurrent'], $this->errors, [], null);
        $data['pwa_active_nav'] = 'dashboard';

        $this->view('pwa/dashboard', $data);
    }

    public function ajaxSummary(): void
    {
        $date    = $this->request['date'] ?? date('Y-m-d');
        $summary = $this->safeFetch([$this->salesStatisticsService, 'getDailySummary'], $this->errors, $date, null);

        $this->json([
            'success' => true,
            'data'    => $summary,
            'isToday' => ($date === date('Y-m-d')),
            'date'    => $date,
        ])->send();
    }

    public function ajaxAlerts(): void
    {
        $stockLevels = $this->safeFetch(
            [$this->materialInventoryService, 'getStockLevels'],
            $this->errors,
            [],
            []
        ) ?? [];

        $alerts = [];
        foreach ($stockLevels as $item) {
            $current = (float) $item->getCurrentQuantity();
            $minimum = (float) $item->getMinimumQuantityPerDay();
            if ($minimum > 0 && $current < $minimum) {
                $alerts[] = [
                    'id_material'   => $item->getIdMaterial(),
                    'material_name' => $item->getMaterialName(),
                    'current'       => $current,
                    'minimum'       => $minimum,
                    'unit'          => $item->getUnitName(),
                    'category'      => $item->getCategoryName(),
                ];
            }
        }

        // Sort by most critical (biggest shortage ratio first)
        usort($alerts, function ($a, $b) {
            $ratioA = $a['minimum'] > 0 ? $a['current'] / $a['minimum'] : 1;
            $ratioB = $b['minimum'] > 0 ? $b['current'] / $b['minimum'] : 1;
            return $ratioA <=> $ratioB;
        });

        $this->json([
            'success' => true,
            'count'   => count($alerts),
            'data'    => array_slice($alerts, 0, 10),
        ])->send();
    }
}
