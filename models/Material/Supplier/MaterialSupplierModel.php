<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class MaterialSupplierModel implements \JsonSerializable{
    private $id_brand;
    private $id;
    private $name;
    private $comment;
    private $street;
    private $street_number;
    private $city;
    private $zip;
    private $phone;
    private $email;
    private $integrated_supplier;
    private $type;
    private $lead_time_hours;
    private $delivery_day_numbers = [];

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id_brand = $data['id_brand'] ?? null;
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->comment = $data['comment'] ?? null;
        $this->street = $data['street'] ?? null;
        $this->street_number = $data['street_number'] ?? null;
        $this->city = $data['city'] ?? null;
        $this->zip = $data['zip'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->integrated_supplier = $data['integrated_supplier'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->lead_time_hours = $data['lead_time_hours'] ?? null;
        $this->delivery_day_numbers = $data['delivery_day_numbers'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id_brand' => $this->id_brand,
            'id' => $this->id,
            'name' => $this->name,
            'comment' => $this->comment,
            'street' => $this->street,
            'street_number' => $this->street_number,
            'city' => $this->city,
            'zip' => $this->zip,
            'phone' => $this->phone,
            'email' => $this->email,
            'integrated_supplier' => $this->integrated_supplier,
            'type' => $this->type,
            'lead_time_hours' => $this->lead_time_hours,
            'delivery_day_numbers' => $this->delivery_day_numbers
        ];
    }


    // Gettery

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getComment() {
        return $this->comment;
    }

    public function getStreet() {
        return $this->street;
    }

    public function getStreetNumber() {
        return $this->street_number;
    }

    public function getCity() {
        return $this->city;
    }

    public function getZip() {
        return $this->zip;
    }

    public function getPhone() {
        return $this->phone;
    }

    public function getEmail() {
        return $this->email;
    }

    public function isIntegrated() {
        return $this->integrated_supplier;
    }

    public function getType(){
        return $this->type;
    }

    public function getLeadTimeHours(){
        return $this->lead_time_hours;
    }

    public function getDeliveryDayNumbers(){
        return $this->delivery_day_numbers;
    }


    public function setLeadTimeHours($leadTimeHours){
        $this->lead_time_hours = $leadTimeHours;
    }


    public function setDeliveryDayNumbers($deliveryDayNumbers){
        $this->delivery_day_numbers = $deliveryDayNumbers;
    }

    public function isCentral()
    {
        return strtoupper($this->type) == 'CENTRAL';
    }

    public static function fromArray(array $data) : self
    {
        return new self([
            'id_brand' => $data['id_brand'] ?? null,
            'id' => $data['id'] ?? null,
            'name' => $data['name'] ?? null,
            'comment' => $data['comment'] ?? null,
            'street' => $data['street'] ?? null,
            'street_number' => $data['street_number'] ?? null,
            'city' => $data['city'] ?? null,
            'zip' => $data['zip'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'integrated_supplier' => $data['integrated_supplier'] ?? false,
            'type' => $data['type'] ?? null,
            'lead_time_hours' => $data['lead_time_hours'] ?? null,
            'delivery_day_numbers' => $data['delivery_day_numbers'] ?? []
        ]);
    }
}
