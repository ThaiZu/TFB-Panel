<?php
namespace App\User\Services;

use App\User\Repositories\EmployeeRepository;


class EmployeeService {
    private $employeeRepository;


    public function __construct(EmployeeRepository $employeeRepository) {
        $this->employeeRepository = $employeeRepository;
    }

    public function getAll(array $include = []){
        return $this->employeeRepository->getAll(\GlobalRegistry::get('user')->getIdShop(), $include);
    }

    public function phoneIssues(): array {
        return $this->employeeRepository->phoneIssues((int)\GlobalRegistry::get('user')->getIdShop());
    }

    public function insert($data) {
        $data['id_shop'] = \GlobalRegistry::get('user')->getIdShop();
        return $this->employeeRepository->insert($data);
    }

    public function delete($id_employee) {
        return $this->employeeRepository->delete($id_employee);
    }

    public function patch($id_employee, $data){
        return $this->employeeRepository->patch($id_employee, $data);
    }

    public function softDelete($id_employee, bool $softDelete){
        return $this->employeeRepository->patch($id_employee, ['soft_delete' => (int)$softDelete]);
    }

    public function getById($id, $include = []){
        return $this->employeeRepository->getById($id, $include);
    }

    public function getWorkstations(){
        return $this->employeeRepository->getWorkstations();
    }



}
