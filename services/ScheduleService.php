<?php
namespace App\User\Services;

use App\User\Repositories\ScheduleRepository;


class ScheduleService {
    private $scheduleRepository;


    public function __construct(ScheduleRepository $scheduleRepository) {
        $this->scheduleRepository = $scheduleRepository;
    }

    public function insert($data) {
        return $this->scheduleRepository->insert($data);
    }

    public function delete($id_schedule) {
        return $this->scheduleRepository->delete($id_schedule);
    }

    public function patch($id_schedule, $data){
        return $this->scheduleRepository->patch($id_schedule, $data);
    }

    public function getById($id){
        return $this->scheduleRepository->getById($id);
    }

    public function getEmployeesScheduleBetweenDates($start_date, $end_date){
        return $this->scheduleRepository->getEmployeesScheduleBetweenDates(\GlobalRegistry::get('user')->getIdShop(), $start_date, $end_date);
    }


}