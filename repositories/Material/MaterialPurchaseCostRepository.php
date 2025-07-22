<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\MaterialModel;

class MaterialPurchaseCostRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function update($idMaterial, $idSupplier, $data)
    {
        $response = $this->apiClient->patch("/materials/{$idMaterial}/suppliers/{$idSupplier}", $data);
        return $response;
    }


}