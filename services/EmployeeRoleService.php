<?php
namespace App\User\Services;

use App\User\Repositories\EmployeeRepository;
use App\User\Repositories\EmployeeRoleRepository;


class EmployeeRoleService {
    private $employeeRoleRepository;


    public function __construct(EmployeeRoleRepository $employeeRoleRepository) {
        $this->employeeRoleRepository = $employeeRoleRepository;
    }

    public function getAll(){
        return $this->employeeRoleRepository->getAll();
    }


}