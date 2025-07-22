<?php

namespace App\User\Repositories;

use App\User\Models\TransactionModel;

class ZDocRepository
{
    private $apiClient;

    /**
     * @param \App\User\Core\ApiClient $apiClient
     */
    public function __construct(\App\User\Core\ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getZDocDailyPDF($date, $id_shop)
    {
        return $this->apiClient->get("/franchise/{$id_shop}/z-doc/day/{$date}/pdf", false);
    }

    public function getZDocMonthYearPDF($year, $month, $id_shop)
    {
        return $this->apiClient->get("/franchise/{$id_shop}/z-doc/year/{$year}/month/{$month}/pdf", false);
    }
}