<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeModel;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\Material\OrderModel;
use App\User\Models\MaterialModel;
use App\User\Models\MaterialPackExtendedModel;
use App\User\Models\MaterialRequisitionModel;
use App\User\Models\MaterialSupplierModel;
use App\User\Models\RequisitionItemModel;

class MaterialRequisitionRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getRequisitionData($idShop, $data)
    {
        $query = http_build_query($data);

        $response = $this->apiClient->get("/shops/$idShop/material-requisitions/list?$query", $data);

        $requisitions = [];
        if (isset($response['data'])) {
            foreach ($response['data'] as $requisitionData) {
                $defaultPack =  !empty($requisitionData['default_pack'])
                    ? MaterialPackExtendedModel::fromArray($requisitionData['default_pack'])
                    : null;

                $requisitionItem = RequisitionItemModel::fromArray($requisitionData, [], $defaultPack);

                $requisitions[] = $requisitionItem;
            }
        }

        return $requisitions;
    }

    public function insert($idShop, $data)
    {
        return $this->apiClient->post("/shops/$idShop/material-requisitions", $data);
    }

    public function patch($idRequisition, $data)
    {
        return $this->apiClient->patch("/material-requisitions/$idRequisition", $data);
    }

    public function convertToOrder($id, $data)
    {
        return $this->apiClient->post("/material-requisitions/$id/convert", $data);
    }

    public function getDocument($id)
    {
        return $this->apiClient->get("/material-requisitions/$id/document", false);
    }

    public function getAll($idShop)
    {
        $response = $this->apiClient->get("/shops/$idShop/material-requisitions");
        return array_map(
            fn(array $item) => MaterialRequisitionModel::fromArray($item),
            $response['data'] ?? []
        );
    }

    public function getByStatus($idShop, $status)
    {
        $response = $this->apiClient->get("/shops/$idShop/material-requisitions?status=$status&include=materials,packs");
        return array_map(
            fn(array $item) => MaterialRequisitionModel::fromArray($item),
            $response['data'] ?? []
        );
    }

    public function getById($id)
    {
        $response = $this->apiClient->get("/material-requisitions/$id?include=materials,packs");
        return MaterialRequisitionModel::fromArray($response['data'] ?? []);
    }

    public function getRequisitionByIdWithItemsBySupplier($idRequisition, $idSupplier)
    {
        $response = $this->apiClient->get("/material-requisitions/$idRequisition/suppliers/$idSupplier?include=materials,packs");
        return MaterialRequisitionModel::fromArray($response['data'] ?? []);
    }
}