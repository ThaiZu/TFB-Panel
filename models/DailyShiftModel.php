<?php
namespace App\User\Models;

/**
 * Model dla użytkowników systemu franczyzowego
 */
class DailyShiftModel implements \JsonSerializable{

    private $id;
    private $shift_date;
    private $id_device;
    private $id_opening_employee;
    private $id_closing_employee;
    private $opening_time;
    private $closing_time;
    private $initial_cash;
    private $final_cash;
    private $create_timestamp;
    private $opening_employee_display_name;
    private $closing_employee_display_name;
    private $left_cash_for_next_day;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->shift_date = $data['shift_date'] ?? null;
        $this->id_device = $data['id_device'] ?? null;
        $this->id_opening_employee = $data['id_opening_employee'] ?? null;
        $this->id_closing_employee = $data['id_closing_employee'] ?? null;
        $this->opening_time = $data['opening_time'] ?? null;
        $this->closing_time = $data['closing_time'] ?? null;
        $this->initial_cash = $data['initial_cash'] ?? null;
        $this->final_cash = $data['final_cash'] ?? null;
        $this->create_timestamp = $data['create_timestamp'] ?? null;
        $this->opening_employee_display_name = $data['opening_employee_display_name'] ?? null;
        $this->closing_employee_display_name = $data['closing_employee_display_name'] ?? null;
        $this->left_cash_for_next_day = $data['left_cash_for_next_day'] ?? null;

    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'shift_date' => $this->shift_date,
            'id_device' => $this->id_device,
            'id_opening_employee' => $this->id_opening_employee,
            'id_closing_employee' => $this->id_closing_employee,
            'opening_time' => $this->opening_time,
            'closing_time' => $this->closing_time,
            'initial_cash' => $this->initial_cash,
            'final_cash' => $this->final_cash,
            'create_timestamp' => $this->create_timestamp,
            'opening_employee_display_name' => $this->opening_employee_display_name,
            'closing_employee_display_name' => $this->closing_employee_display_name,
            'left_cash_for_next_day' => $this->left_cash_for_next_day
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getShiftDate() {
        return $this->shift_date;
    }

    public function getIdDevice() {
        return $this->id_device;
    }

    public function getIdOpeningEmployee() {
        return $this->id_opening_employee;
    }

    public function getIdClosingEmployee() {
        return $this->id_closing_employee;
    }

    public function getOpeningTime() {
        return $this->opening_time;
    }

    public function getClosingTime() {
        return $this->closing_time;
    }

    public function getInitialCash() {
        return $this->initial_cash;
    }

    public function getFinalCash() {
        return $this->final_cash;
    }

    public function getCreateTimestamp() {
        return $this->create_timestamp;
    }

    public function getOpeningEmployeeDisplayName() {
        return $this->opening_employee_display_name;
    }

    public function getClosingEmployeeDisplayName() {
        return $this->closing_employee_display_name;
    }

    public function getLeftCashForNextDay() {
        if(is_null($this->left_cash_for_next_day)) return 0.00;
        return $this->left_cash_for_next_day;
    }

}