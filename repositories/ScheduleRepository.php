<?php
namespace App\User\Repositories;

use App\User\Core\ApiClient;
use App\User\Models\ScheduleModel;

class ScheduleRepository {
    private $apiClient;

    public function __construct(ApiClient $apiClient) {
        $this->apiClient = $apiClient;
    }

    public function insert($data){
        $response = $this->apiClient->post("/schedule", $data);

        return $response;
    }

    public function delete($id_schedule){
        $response = $this->apiClient->delete("/schedule/$id_schedule");
        return $response;
    }

    public function patch($id_schedule, $data){
        $response = $this->apiClient->patch("/schedule/$id_schedule", $data);
        return $response;
    }

    public function getById($id){
        $response = $this->apiClient->get("/franchise/schedule/$id");

        return $response['data'] ? new ScheduleModel($response['data']) : null;
    }


    public function getEmployeesScheduleBetweenDates($id_shop, $start_date, $end_date) {

        $params['start_date'] = $start_date;
        $params['end_date'] = $end_date;

        // Budowanie ciągu zapytania
        $searched_string = http_build_query($params);

        $response = $this->apiClient->get("/shops/$id_shop/schedule?$searched_string");
        $schedule = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $scheduleData){
                $schedule[] = new ScheduleModel($scheduleData);
            }
        }

        return $schedule;
    }

    public function getScheduleByYearMonthDay($id_shop, $year, $month, $day) {
        $response = $this->apiClient->get("/franchise/$id_shop/schedule?year={$year}&month={$month}T&day={$day}");
        $schedule = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $scheduleData){
                $schedule[] = new ScheduleModel($scheduleData);
            }
        }

        return $schedule;
    }
}