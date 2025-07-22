<?php
namespace App\User\Services;

use App\User\Repositories\DashboardRepository;


class DashboardService {
    private $dashboardRepository;


    public function __construct(DashboardRepository $dashboardRepository) {
        $this->dashboardRepository = $dashboardRepository;
    }



}