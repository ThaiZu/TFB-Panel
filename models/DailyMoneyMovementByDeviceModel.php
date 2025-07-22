<?php
namespace App\User\Models;

/**
 * Model dla użytkowników systemu franczyzowego
 */
class DailyMoneyMovementByDeviceModel {
    private $id_device;
    private $device_name;
    private $movement_date;
    private $previous_day_cash;
    private $initial_cash;
    private $total_income;
    private $total_cash_income;
    private $total_card_income;
    private $total_withdrawals;
    private $withdrawals = [];
    private $end_of_day_funds;
    private $funds_for_next_day;
    private $opening_day_employee_display_name;
    private $closing_day_employee_display_name;
    private $previous_closing_day_employee_display_name;

    public function __construct($data) {
        $this->id_device = $data['id_device'] ?? null;
        $this->device_name = $data['device_name'] ?? "";
        $this->movement_date = $data['movement_date'] ?? null;
        $this->previous_day_cash = $data['previous_day_cash'] ?? 0.00;
        $this->initial_cash = $data['initial_cash'] ?? 0.00;
        $this->total_income = $data['total_income'] ?? 0.00;
        $this->total_cash_income = $data['total_cash_income'] ?? 0.00;
        $this->total_card_income = $data['total_card_income'] ?? 0.00;
        $this->total_withdrawals = $data['total_withdrawals'] ?? 0.00;
        $this->withdrawals = $data['withdrawals'] ?? [];
        $this->end_of_day_funds = $data['end_of_day_funds'] ?? 0.00;
        $this->funds_for_next_day = $data['funds_for_next_day'] ?? 0.00;
        $this->opening_day_employee_display_name = $data['opening_day_employee_display_name'] ?? "";
        $this->closing_day_employee_display_name = $data['closing_day_employee_display_name'] ?? "";
        $this->previous_closing_day_employee_display_name = $data['previous_closing_day_employee_display_name'] ?? "";
    }

    public function getIdDevice() {
        return $this->id_device;
    }

    public function getDeviceName() {
        return $this->device_name;
    }

    public function getMovementDate() {
        return $this->movement_date;
    }

    public function getPreviousDayCash() {
        return $this->previous_day_cash;
    }

    public function getInitialCash() {
        return $this->initial_cash;
    }

    public function getTotalIncome() {
        return $this->total_income;
    }

    public function getTotalCashIncome() {
        return $this->total_cash_income;
    }

    public function getTotalCardIncome() {
        return $this->total_card_income;
    }

    public function getTotalWithdrawals() {
        return $this->total_withdrawals;
    }

    public function getWithdrawals() {
        return $this->withdrawals;
    }

    public function getEndofDayFunds() {
        return $this->end_of_day_funds;
    }

    public function getFundsForNextDay() {
        return $this->funds_for_next_day;
    }

    public function getOpeningDayEmployeeDisplayName() {
        return $this->opening_day_employee_display_name;
    }

    public function getClosingDayEmployeeDisplayName() {
        return $this->closing_day_employee_display_name;
    }

    public function getPreviousClosingDayEmployeeDisplayName() {
        return $this->previous_closing_day_employee_display_name;
    }

}