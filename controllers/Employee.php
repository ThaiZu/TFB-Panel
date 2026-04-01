<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;

class Employee extends Controller
{
    private $employeeService;
    private $employeeRoleService;
    private $shopService;
    private $scheduleService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->employeeService = $serviceFactory->createEmployeeService();
        $this->employeeRoleService = $serviceFactory->createEmployeeRoleService();
        $this->shopService = $serviceFactory->createShopService();
        $this->scheduleService = $serviceFactory->createScheduleService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }

    public function manage($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new")
        {
            $data['production_areas'] = $this->employeeService->getProductionAreas();
            $data['workstations'] = $this->shopService->getWorkstations();


            if($_SERVER['REQUEST_METHOD'] == "POST"){
                $response = $this->employeeService->insert($_POST);
                if($response['success'])
                {
                    redirect('Employee/manage/profile/' . $response['inserted_id']);
                } else{
                    $this->warnings = ['warn' => $response['description']];
                }
            }
        }else if($action == "edit")
        {
            $data['row'] = $this->employeeService->getById($id);
            $data['production_areas'] = $this->employeeService->getProductionAreas();
            $data['workstations'] = $this->shopService->getWorkstations();

            if($_SERVER['REQUEST_METHOD'] == "POST"){

                $response = $this->employeeService->patch($id, $_POST);
                if($response['success'])
                {
                    redirect('Employee/manage/profile/' . $id);
                } else{
                    $this->warnings = ['warn' => $response['description']];
                }
            }
        }else if($action == "delete")
        {
            $data['row'] = $this->employeeService->getById($id);
            if($_SERVER['REQUEST_METHOD'] == "POST"){
                if($this->employeeService->delete($id))
                {
                    redirect('Employee/manage/list');
                }
            }
        } else if($action == "list")
        {
            $data['employees'] = $this->employeeService->getAll();

        } else if($action == "profile")
        {
            $data['employee'] = $this->employeeService->getById($id);
//            $data['employee']['role'] = getSelectedKeyArray($data['employee_data']['employee_role'], "id_employee_role");
//            $data['employee']['role'] = [];
            $data['roles'] = $this->employeeRoleService->getAll();

//            $employee_courses = $this->employeeService->getCourses($id);
            $employee_courses = [];
            $data['realised_courses'] = [];
            $data['pending_courses'] = [];



            foreach ($employee_courses as $employee_course)
            {
                if($employee_course['is_realised'] == 1){
                    array_push($data['realised_courses'], $employee_course);
                } else {
                    array_push($data['pending_courses'], $employee_course);
                }
            }

//            $skills = $franchiseeEmployeeModel->getSkills($id);
            $skills = [];
//            $data['available_skills'] = $skills['available_skills'];
//            $missing_skills = $franchiseeEmployeeModel->getMissingSkills($skills);
            $missing_skills = [];

//            $data['missing_skills'] = $franchiseeEmployeeSkillModel->setPendingCourseData($missing_skills, $data['pending_courses']);
            $data['missing_skills'] = [];

            //$data['skills'] = $franchiseeEmployeeModel->getSkills($id);
//            $data['skills'] = $franchiseeEmployeeSkillModel->getAll(['name' => 'asc']);
            $data['skills'] = [];
//            $data['instructors'] = $courseInstructorModel->getAll(['display_name' => 'asc']);
            $data['instructors'] = [];


//            if($_SERVER['REQUEST_METHOD'] == "POST"){
//                if($franchiseeEmployeeModel->assignRole($id, $_POST)['success'])
//                {
//                    redirect('FranchiseeEmployee/employees/profile/' . $id);
//                }
//            }

        }else
        {
            redirect('_404');
        }


        $data['errors'] = $this->errors;
        $data['information'] = $this->information;
        $data['warnings'] = $this->warnings;
        $data['successes'] = $this->successes;
        $this->view('employee/manage', $data);
    }

    public function schedule($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new"){


        } else {

        }



        $this->view("franchise/schedule", $data);
    }

//    public function loadEmployeesScheduleBetweenDates($start_date, $end_date)
//    {
//        $response = $this->scheduleService->getEmployeesScheduleBetweenDates($start_date, $end_date);
//        header('Content-Type: application/json');
//        echo json_encode($response);
//    }

    public function getEarnings($id_employee)
    {
        $response = $this->employeeService->getById($id_employee);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function updateEmployeeData($id_employee)
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->employeeService->patch($id_employee, $data);

        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function toggleSoftDelete($id_employee)
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (stripos($contentType, 'application/json') !== false) {
            $json = file_get_contents('php://input');
            $data = json_decode($json, true);
        }

        $response = $this->employeeService->softDelete($id_employee, (bool)($data['soft_delete'] ?? false));

        header('Content-Type: application/json');
        echo json_encode($response);
    }

//    public function insertSchedule()
//    {
//        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
//
//        if (stripos($contentType, 'application/json') !== false) {
//            $json = file_get_contents('php://input');
//            $data = json_decode($json, true);
//        }
//
//        $response = $this->scheduleService->insert($data);
//
//        header('Content-Type: application/json');
//        echo json_encode($response);
//    }

//    public function removeSchedule($id_schedule)
//    {
//        $response = $this->scheduleService->delete($id_schedule);
//        header('Content-Type: application/json');
//        echo json_encode($response);
//    }

//    public function updateSchedule($id_schedule)
//    {
//        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
//
//        if (stripos($contentType, 'application/json') !== false) {
//            $json = file_get_contents('php://input');
//            $data = json_decode($json, true);
//        }
//
//        $response = $this->scheduleService->patch($id_schedule, $data);
//
//        header('Content-Type: application/json');
//        echo json_encode($response);
//    }

    public function getSalespersons()
    {
        $response = $this->employeeService->getAll();
        header('Content-Type: application/json');
        echo json_encode($response);
    }
}