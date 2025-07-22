<?php
namespace App\User\Repositories;

use App\Core\ApiClient;
use App\User\Models\ScheduleModel;

class DashboardRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }


}