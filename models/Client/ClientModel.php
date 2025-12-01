<?php
namespace App\User\Models;

/**
 * Model dla klientów
 */
class ClientModel implements \JsonSerializable{
    private $id;
    private $id_main_shop;
    private $is_b2b;
    private $name;
    private $surname;
    private $company_name;
    private $tax_number;
    private $can_deferral;
    private $street;
    private $street_number;
    private $city;
    private $zip;
    private $comment;
    private $phone;
    private $email;
    private $payment_terms;
    private $personal_discount_percent;
    private $create_timestamp;
    private $already_added;
    private $absolute_name;
    private $peppol_identifier;
    private $peppol_verified;

    /**
     * Konstruktor klasy ClientModel
     *
     * @param array $data Tablica danych klienta
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_main_shop = $data['id_main_shop'] ?? null;
        $this->is_b2b = $data['is_b2b'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->surname = $data['surname'] ?? null;
        $this->company_name = $data['company_name'] ?? null;
        $this->tax_number = $data['tax_number'] ?? null;
        $this->can_deferral = $data['can_deferral'] ?? null;
        $this->street = $data['street'] ?? null;
        $this->street_number = $data['street_number'] ?? null;
        $this->city = $data['city'] ?? null;
        $this->zip = $data['zip'] ?? null;
        $this->comment = $data['comment'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->payment_terms = $data['payment_terms'] ?? null;
        $this->personal_discount_percent = $data['personal_discount_percent'] ?? null;
        $this->create_timestamp = $data['create_timestamp'] ?? null;
        $this->already_added = $data['already_added'] ?? null;
        $this->peppol_identifier = $data['peppol_identifier'] ?? null;
        $this->peppol_verified = $data['peppol_verified'] ?? null;
        $this->absolute_name = is_null($this->company_name) ? $this->name . " " . $this->surname : $this->company_name;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_main_shop' => $this->id_main_shop,
            'is_b2b' => $this->is_b2b,
            'name' => $this->name,
            'surname' => $this->surname,
            'company_name' => $this->company_name,
            'tax_number' => $this->tax_number,
            'can_deferral' => $this->can_deferral,
            'street' => $this->street,
            'street_number' => $this->street_number,
            'city' => $this->city,
            'zip' => $this->zip,
            'comment' => $this->comment,
            'phone' => $this->phone,
            'email' => $this->email,
            'payment_terms' => $this->payment_terms,
            'personal_discount_percent' => $this->personal_discount_percent,
            'create_timestamp' => $this->create_timestamp,
            'already_added' => $this->already_added,
            'absolute_name' => $this->absolute_name,
            'peppol_identifier' => $this->peppol_identifier,
            'peppol_verified' => $this->peppol_verified
        ];
    }


    // Gettery

    public function getId() {
        return $this->id;
    }

    public function getIdMainShop() {
        return $this->id_main_shop;
    }

    public function getIsB2B() {
        return $this->is_b2b;
    }

    public function getName() {
        return $this->name;
    }

    public function getSurname() {
        return $this->surname;
    }

    public function getFullname() {
        return $this->name . " " . $this->surname;
    }

    public function getCompanyName() {
        return $this->company_name;
    }
    
    public function getTaxNumber() {
        return $this->tax_number;
    }

    public function getCanDeferral() {
        return $this->can_deferral;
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

    public function getComment() {
        return $this->comment;
    }

    public function getPhone() {
        return $this->phone;
    }

    public function getEmail() {
        return $this->email;
    }

    public function getPaymentTerms() {
        return $this->payment_terms;
    }

    public function getPersonalDiscountPercent() {
        return $this->personal_discount_percent;
    }

    public function getCreateTimestamp() {
        return $this->create_timestamp;
    }

    public function getAlreadyAdded() {
        return $this->already_added;
    }

    public function getAbsoluteName() {
        return $this->absolute_name;
    }

    public function getPeppolIdentifier() {
        return $this->peppol_identifier;
    }

    public function IsPeppolVerified() {
        return $this->peppol_verified;
    }
}
