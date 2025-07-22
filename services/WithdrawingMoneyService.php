<?php

namespace App\User\Services;

use App\User\Models\DeviceIncomeModel;
use App\User\Repositories\TransactionRepository;
use App\User\Repositories\WithdrawingMoneyRepository;

class WithdrawingMoneyService
{
    private $withdrawingMoneyRepository;


    /**
     * @param WithdrawingMoneyRepository $withdrawingMoneyRepository
     */
    public function __construct(
        WithdrawingMoneyRepository $withdrawingMoneyRepository
    )
    {
        $this->withdrawingMoneyRepository = $withdrawingMoneyRepository;
    }


    public function getByDeviceAndDate($id_device, $date) {
        $params = [
            'id_device' => $id_device,
            'withdrawing_date' => $date
        ];

        return $this->withdrawingMoneyRepository->where($id_device, $params);
    }

    public function getByDeviceAndDateWithSum($id_device, $date)
    {
        $response = [
            'withdrawals' => [],
            'sum' => 0.00
        ];

        $withdrawals = $this->getByDeviceAndDate($id_device, $date);

        if(!empty($withdrawals)){
            foreach ($withdrawals as $withdrawal){
                $response['withdrawals'][] = $withdrawal;
                $response['sum'] += $withdrawal->getAmount();
            }
        }

        return $response;
    }


}