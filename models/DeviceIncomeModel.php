<?php
namespace App\User\Models;

use DateTime;

/**
 * Informacje o urządzeniu
 */
class DeviceIncomeModel {
    private $id_device;
    private $id_shop;
    private $device_name;
    private $income_date;
    private $total_income;
    private $total_cash_income;
    private $total_card_income;

    public function __construct($data) {
        $this->id_device = $data['id_device'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->device_name = $data['device_name'] ?? null;
        $this->total_income = $data['total_income'] ?? 0;
        $this->total_cash_income = $data['total_cash_income'] ?? 0;
        $this->total_card_income = $data['total_card_income'] ?? 0;

        if($data['income_date'] == null){
            $this->income_date = null;
        }else {
            try {
                $dateTime = new DateTime($data['income_date']);
                $only_date = $dateTime->format('Y-m-d');
            } catch (\Exception $e) {
                $only_date = null;
            }

            $this->income_date = $only_date;
        }
    }

    public function getIdDevice() {
        return $this->id_device;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getDeviceName() {
        return $this->device_name;
    }

    public function getIncomeDate() {
        return $this->income_date;
    }

    public function getTotalIncome() {
        return $this->total_card_income;
    }

    public function getTotalCashIncome() {
        return $this->total_cash_income;
    }

    public function getTotalCardIncome() {
        return $this->total_income;
    }

    public function addTotalIncome($amount) {
        // Sprawdza, czy total_income jest zainicjowane
        if (!isset($this->total_income)) {
            $this->total_income = 0;
        }

        // Dodaje przekazaną kwotę do total_income
        $this->total_income += $amount;
    }

    public function addCashIncome($amount) {
        if (!isset($this->total_cash_income)) {
            $this->total_cash_income = 0;
        }

        $this->total_cash_income += $amount;
    }

    public function addCardIncome($amount) {
        if (!isset($this->total_card_income)) {
            $this->total_card_income = 0;
        }

        $this->total_card_income += $amount;
    }

    public function setDeviceName($device_name)
    {
        $this->device_name = $device_name;
    }
}