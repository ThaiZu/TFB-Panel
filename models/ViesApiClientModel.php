<?php
namespace App\User\Models;

/**
 * Model dla klientów
 */
class ViesApiClientModel implements \JsonSerializable{
    public $uid;
    public $country_code;
    public $vat_number;
    public $valid;
    public $trader_name;
    public $trader_company_type;
    public $trader_address;
    public $id;
    public $date;
    public $source;
    public $street;
    public $street_number;
    public $postal_code;
    public $city;

    /**
     * Konstruktor klasy ClientModel
     *
     * @param array $data Tablica danych klienta
     */
    public function __construct(array $data) {
        $this->uid = $data['uid'] ?? null;
        $this->country_code = $data['countryCode'] ?? null;
        $this->vat_number = $data['vatNumber'] ?? null;
        $this->valid = $data['valid'] ?? null;
        $this->trader_name = $data['traderName'] ?? null;
        $this->trader_company_type = $data['traderCompanyType'] ?? null;
        $this->trader_address = $data['traderAddress'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->date = $data['date'] ?? null;
        $this->source = $data['source'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'uid' => $this->uid,
            'country_code' => $this->country_code,
            'vat_number' => $this->vat_number,
            'valid' => $this->valid,
            'trader_name' => $this->trader_name,
            'trader_company_type' => $this->trader_company_type,
            'trader_address' => $this->trader_address,
            'id' => $this->id,
            'date' => $this->date,
            'source' => $this->source
        ];
    }

    public function getUid() {
        return $this->uid;
    }

    public function getCountryCode() {
        return $this->country_code;
    }

    public function getVatNumber() {
        return $this->vat_number;
    }

    public function getValid() {
        return $this->valid;
    }

    public function getTraderName() {
        return $this->trader_name;
    }

    public function getTraderCompanyType() {
        return $this->trader_company_type;
    }

    public function getTraderAddress() {
        return $this->trader_address;
    }

    public function getId() {
        return $this->id;
    }

    public function getDate() {
        return $this->date;
    }

    public function getSource() {
        return $this->source;
    }

    public function getStreet() {
        return $this->street;
    }

    public function getStreetNumber() {
        return $this->street_number;
    }

    public function getPostalCode() {
        return $this->postal_code;
    }

    public function getCity() {
        return $this->city;
    }



}
