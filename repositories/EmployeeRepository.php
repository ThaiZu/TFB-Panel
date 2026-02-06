<?php
namespace App\User\Repositories;

use App\User\Models\EmployeeModel;
use App\User\Core\ApiClient;
use App\User\Models\EmployeeProductionAreaModel;
use App\User\Models\EmployeeWorkstationModel;

class EmployeeRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data){
        $response = $this->apiClient->post("/employees", $data);

        return $response;
    }

    public function delete($id_employee){
        $response = $this->apiClient->delete("/employees/{$id_employee}");

        return $response['success'];
    }

    public function patch($id_employee, $data){
        return $this->apiClient->patch("/employees/$id_employee", $data);
    }

    public function getById($id, array $include = []){
        $queryStr = "";
        if(!empty($include)) {
            $includeStr = implode(',', $include);
            $queryStr .= ($queryStr === "" ? "?" : "&") . "include=" . urlencode($includeStr);
        }


        $response = $this->apiClient->get("/employees/{$id}$queryStr");

        return $response['data'] ? new EmployeeModel($response['data']) : null;
    }

    public function getAll($id_shop) {
        $response = $this->apiClient->get("/shops/{$id_shop}/employees");
        $employees = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $employeeData){
                $employees[] = new EmployeeModel($employeeData);
            }
        }

        return $employees;
    }

    public function getWorkstations() {
        $response = $this->apiClient->get("/shops/workstations");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new EmployeeWorkstationModel($obj);
            }
        }

        return $objects;
    }

    public function getProductionAreas() {
        $response = $this->apiClient->get("/shops/production-areas");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new EmployeeProductionAreaModel($obj);
            }
        }

        return $objects;
    }
}