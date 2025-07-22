<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\EmployeeRoleModel;

class EmployeeRoleRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function getAll() {
        $response = $this->apiClient->get("/franchisee-employee-roles");
        $roles = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $data){
                $roles[] = new EmployeeRoleModel($data);
            }
        }

        return $roles;
    }
}