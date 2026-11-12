<?php
namespace App\User\Repositories;

use App\User\Models\EmployeeModel;
use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\Structure\WorkstationModel;

class EmployeeRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function phoneIssues(int $shop): array {
        $response = $this->apiClient->get("/shops/{$shop}/employees");
        if (!isset($response['data']) || !is_array($response['data']) || ($response['code'] ?? 200) !== 200) {
            return ['code' => 503, 'message' => 'Employee phone audit unavailable'];
        }
        $count = count(array_filter($response['data'], fn($employee) => empty($employee['soft_delete']) && empty($employee['phone_e164'])));
        return ['code' => 200, 'count' => $count];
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

    public function getAll($id_shop, array $include = []) {
        $queryStr = !empty($include) ? '?include=' . urlencode(implode(',', $include)) : '';
        $response = $this->apiClient->get("/shops/{$id_shop}/employees{$queryStr}");
        $employees = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $employeeData){
                $employees[] = new EmployeeModel($employeeData);
            }
        }

        return $employees;
    }

    public function getWorkstations() {
        $response = $this->apiClient->get("/operational-framework/workstations");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $obj){
                $objects[] = new WorkstationModel($obj);
            }
        }

        return $objects;
    }

}
