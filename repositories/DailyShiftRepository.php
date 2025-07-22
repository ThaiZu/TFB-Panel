<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\DailyShiftModel;

class DailyShiftRepository {
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getByDateAndIdDevice($date, $id_device) {
        $response = $this->apiClient->get("/daily-shift?shift_date={$date}&id_device={$id_device}");
        return $response['data'] ? new DailyShiftModel($response['data'][0]) : null;
    }


}