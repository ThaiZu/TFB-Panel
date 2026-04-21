<?php
namespace App\User\Services;

use App\User\Repositories\B2BDashboardRepository;

class B2BDashboardService
{
    public function __construct(private B2BDashboardRepository $repo) {}

    public function getDashboard(int $shopId, int $year, int $month): ?array
    {
        return $this->repo->getDashboard($shopId, $year, $month);
    }
}

