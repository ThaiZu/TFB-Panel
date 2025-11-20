<?php
namespace App\User\Repositories\Product\Evidence;

use App\User\Core\ApiClient;
use App\User\Models\Product\Evidence\WasteEvidenceModel;

class WasteRepository
{
    
    public function __construct(
        private ApiClient $apiClient
    )
    {
    }


    public function getAll($idShop, $dateFrom, $dateTo)
    {
        $query = "?date_from={$dateFrom}&date_to={$dateTo}";

        $resp = $this->apiClient->get("/shops/{$idShop}/products/waste$query");
        return WasteEvidenceModel::fromArray($resp['data']);
    }

    public function getGeneralSummaryPDF($idShop, $dateFrom, $dateTo)
    {
        $query = "?date_from={$dateFrom}&date_to={$dateTo}";
        return $this->apiClient->get("/shops/{$idShop}/products/waste-evidence/general/pdf$query", false);
    }

    public function getFullSummaryPDF($idShop, $dateFrom, $dateTo)
    {
        $query = "?date_from={$dateFrom}&date_to={$dateTo}";
        return $this->apiClient->get("/shops/{$idShop}/products/waste-evidence/full/pdf$query", false);
    }

}