<?php

namespace App\User\Controllers;

use App\User\Core\ServiceFactory;

class Franchise extends Controller
{
    private $scheduleService;
    private $employeeService;
    private $transactionService;
    private $dailyShiftService;

    public function __construct(ServiceFactory $serviceFactory) {
        $this->scheduleService = $serviceFactory->createScheduleService();
        $this->employeeService = $serviceFactory->createEmployeeService();
        $this->transactionService = $serviceFactory->createTransactionService();
        $this->dailyShiftService = $serviceFactory->createDailyShiftService();
    }

    public function index()
    {
        $this->view("dashboard/dashboard");
    }



    public function shift($action = null, $id = null)
    {
        $data['action'] = $action;

        if($action == "new"){


        } else {

        }



        $this->view("franchise/shift", $data);
    }

    public function getShopMvt($date)
    {
        $response = $this->dailyShiftService->getDailyMoneyMovementGroupedByDevices($date);

        // Konwersja obiektów na tablice
        $result = array_map(function ($item) {
            return [
                'id_device' => $item->getIdDevice(),
                'device_name' => $item->getDeviceName(),
                'movement_date' => $item->getMovementDate(),
                'previous_day_cash' => $item->getPreviousDayCash(),
                'initial_cash' => $item->getInitialCash(),
                'total_income' => $item->getTotalIncome(),
                'total_cash_income' => $item->getTotalCashIncome(),
                'total_card_income' => $item->getTotalCardIncome(),
                'total_withdrawals' => $item->getTotalWithdrawals(),
                'withdrawals' => array_map(function ($withdrawal) {
                    return [
                        'id' => $withdrawal->getId(),
                        'id_employee' => $withdrawal->getIdEmployee(),
                        'id_device' => $withdrawal->getIdDevice(),
                        'amount' => $withdrawal->getAmount(),
                        'id_reason' => $withdrawal->getIdReason(),
                        'withdrawing_timestamp' => $withdrawal->getWithdrawingTimestamp(),
                        'employee_display_name' => $withdrawal->getEmployeeDisplayName(),
                        'reason_content' => $withdrawal->getReasonContent(),
                    ];
                }, $item->getWithdrawals()),
                'end_of_day_funds' => $item->getEndOfDayFunds(),
                'funds_for_next_day' => $item->getFundsForNextDay(),
                'opening_day_employee_display_name' => $item->getOpeningDayEmployeeDisplayName(),
                'closing_day_employee_display_name' => $item->getClosingDayEmployeeDisplayName(),
            ];
        }, $response);

        header('Content-Type: application/json');
        echo json_encode($result);
    }




}