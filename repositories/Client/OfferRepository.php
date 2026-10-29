<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;
use App\User\Models\OfferModel;

class OfferRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data){
        $response = $this->apiClient->post("/offers", $data);

        return $response;
    }

    public function convertToOrder($id, $data){
        return $this->apiClient->post("/offers/$id/convert-to-order", $data);
    }

    public function delete($id){
        $response = $this->apiClient->delete("/offers/{$id}");

        return $response;
    }

    public function patch($id, $data){
        return $this->apiClient->patch("/offers/$id", $data);
    }

    public function getById($id, $includeProducts, $includeClient){
        $query = $this->getIncludeQuery($includeProducts, $includeClient);

        $response = $this->apiClient->get("/offers/{$id}{$query}");

        return $response['data'] ? new OfferModel($response['data']) : null;
    }

    public function getAll($id_shop, $includeProducts, $includeClient) {

        $query = $this->getIncludeQuery($includeProducts, $includeClient);

        $response = $this->apiClient->get("/shops/{$id_shop}/offers{$query}");
        $offers = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $employeeData){
                $offers[] = new OfferModel($employeeData);
            }
        }

        return $offers;
    }

    public function getIncludeQuery($includeProducts, $includeClient)
    {
        $query = "";

        if($includeProducts || $includeClient){
            $query = "?include=";
            if($includeProducts)
                $query .= "products,";

            if($includeClient)
                $query .= "client,";

            $query = rtrim($query, ",");
        }

        return $query;
    }

    public function getPDFData($id, ?string $language = null)
    {
        return $this->apiClient->get("/offers/{$id}/document" . ($language !== null ? "?" . http_build_query(["lang"=>$language]) : ""), false);
    }
}