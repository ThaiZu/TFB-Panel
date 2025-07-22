<?php
namespace App\User\Models;

/**
 * Informacje o urządzeniu
 */
class DeviceModel {
    private $id;
    private $id_shop;
    private $login;
    private $password;
    private $device_connection_key;
    private $name;
    private $register_datetime;
    private $refresh_token;
    private $admin_pin;
    private $total_income;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->login = $data['login'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->device_connection_key = $data['device_connection_key'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->register_datetime = $data['register_datetime'] ?? null;
        $this->refresh_token = $data['refresh_token'] ?? null;
        $this->admin_pin = $data['admin_pin'] ?? null;
        $this->total_income = $data['total_income'] ?? 0;
    }

    public function getId() {
        return $this->id;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getLogin() {
        return $this->login;
    }

    public function getPassword() {
        return $this->password;
    }

    public function getDeviceConnectionKey() {
        return $this->device_connection_key;
    }

    public function getName() {
        return $this->name;
    }

    public function getRegisterDatetime() {
        return $this->register_datetime;
    }

    public function getRefreshToken() {
        return $this->refresh_token;
    }

    public function getAdminPin() {
        return $this->admin_pin;
    }

    public function getTotalIncome() {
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
}