<?php

use App\User\Repositories\DailyShiftRepository;
use App\User\Services\TransactionService;
use App\User\Services\WithdrawingMoneyService;

class DailyShiftService
{
    private $dailytShiftRepository;
    private $transactionService;
    private $withdrawingMoneyService;

    /**
     * @param DailyShiftRepository $dailyShiftRepository
     */
    public function __construct(
        DailyShiftRepository $dailyShiftRepository,
        TransactionService $transactionService,
        WithdrawingMoneyService $withdrawingMoneyService
    )
    {
        $this->dailytShiftRepository = $dailyShiftRepository;
        $this->transactionService = $transactionService;
        $this->withdrawingMoneyService = $withdrawingMoneyService;
    }


    public function getByDateAndIdDevice($date, $id_device)
    {
        return $this->dailytShiftRepository->getByDateAndIdDevice($date, $id_device);
    }


    public function getDailyMoneyMovementGroupedByDevices($date)
    {
        $deviceIncomeObjects = $this->transactionService->getTotalSalesByShopAndDateGroupedByDevice($date);
        $response = [];


        $prevDateObj = new DateTime($date);
        $prevDateObj->modify('-1 day');

        if(!empty($deviceIncomeObjects)){
            foreach ($deviceIncomeObjects as $deviceIncomeObject)
            {

                $previousShiftObj = $this->getByDateAndIdDevice($prevDateObj->format('Y-m-d'), $deviceIncomeObject->getIdDevice());
                if(is_null($previousShiftObj)){
                    $cash_left = 0.00;
                    $prev_closing_employee = "";
                }else{
                    $cash_left = $previousShiftObj->getLeftCashForNextDay();
                    $prev_closing_employee = $previousShiftObj->getClosingEmployeeDisplayName();
                }


                $dailyShiftObj = $this->getByDateAndIdDevice($date, $deviceIncomeObject->getIdDevice());
                if(is_null($dailyShiftObj)) continue;

                $withdrawal_elem = $this->withdrawingMoneyService->getByDeviceAndDateWithSum($deviceIncomeObject->getIdDevice(), $date);


                $response[] = new \App\User\Models\DailyMoneyMovementByDeviceModel([
                    'id_device' => $deviceIncomeObject->getIdDevice(),
                    'device_name' => $deviceIncomeObject->getDeviceName(),
                    'movement_date' => $date,
                    'previous_day_cash' => $cash_left,
                    'initial_cash' => $dailyShiftObj->getInitialCash(),
                    'total_income' => $deviceIncomeObject->getTotalIncome(),
                    'withdrawals' => $withdrawal_elem['withdrawals'],
                    'total_withdrawals' => $withdrawal_elem['sum'],
                    'end_of_day_funds' => $dailyShiftObj->getFinalCash(),
                    'funds_for_next_day' => $dailyShiftObj->getLeftCashForNextDay(),
                    'previous_closing_day_employee_display_name' => $prev_closing_employee,
                    'opening_day_employee_display_name' => $dailyShiftObj->getOpeningEmployeeDisplayName(),
                    'closing_day_employee_display_name' => $dailyShiftObj->getClosingEmployeeDisplayName(),
                    'total_cash_income' => $deviceIncomeObject->getTotalCashIncome(),
                    'total_card_income' => $deviceIncomeObject->getTotalCardIncome()
                ]);
            }
        }

        return $response;
    }

}