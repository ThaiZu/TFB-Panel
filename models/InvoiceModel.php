<?php
namespace App\User\Models;

/**
 * Model dla faktur klientów
 */
class InvoiceModel implements \JsonSerializable {
    private $id;
    private $id_shop;
    private $is_b2b_client;
    private $document_number;
    private $invoice_number;
    private $id_client;
    private $consignor_name;
    private $consignor_phone;
    private $consignor_address_1;
    private $consignor_address_2;
    private $consignor_tax_number;
    private $consignor_bank;
    private $consignee_name;
    private $consignee_address_1;
    private $consignee_address_2;
    private $consignee_tax_number;
    private $due_date;
    private $invoiced_date;
    private $deferral_invoice;
    private $was_paid;
    private $days_left_to_pay;
    private $invoice_value;
    private $date_last_emailed;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->is_b2b_client = $data['is_b2b_client'] ?? null;
        $this->document_number = $data['document_number'] ?? null;
        $this->invoice_number = $data['invoice_number'] ?? null;
        $this->id_client = $data['id_client'] ?? null;
        $this->consignor_name = $data['consignor_name'] ?? null;
        $this->consignor_phone = $data['consignor_phone'] ?? null;
        $this->consignor_address_1 = $data['consignor_address_1'] ?? null;
        $this->consignor_address_2 = $data['consignor_address_2'] ?? null;
        $this->consignor_tax_number = $data['consignor_tax_number'] ?? null;
        $this->consignor_bank = $data['consignor_bank'] ?? null;
        $this->consignee_name = $data['consignee_name'] ?? null;
        $this->consignee_address_1 = $data['consignee_address_1'] ?? null;
        $this->consignee_address_2 = $data['consignee_address_2'] ?? null;
        $this->consignee_tax_number = $data['consignee_tax_number'] ?? null;
        $this->due_date = $data['due_date'] ?? null;
        $this->invoiced_date = $data['invoiced_date'] ?? null;
        $this->deferral_invoice = $data['deferral_invoice'] ?? null;
        $this->was_paid = $data['was_paid'] ?? 1;
        $this->days_left_to_pay = $data['days_left_to_pay'] ?? null;
        $this->invoice_value = $data['invoice_value'] ?? null;
        $this->date_last_emailed = $data['date_last_emailed'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'is_b2b_client' => $this->is_b2b_client,
            'document_number' => $this->document_number,
            'invoice_number' => $this->invoice_number,
            'id_client' => $this->id_client,
            'consignor_name' => $this->consignor_name,
            'consignor_phone' => $this->consignor_phone,
            'consignor_address_1' => $this->consignor_address_1,
            'consignor_address_2' => $this->consignor_address_2,
            'consignor_tax_number' => $this->consignor_tax_number,
            'consignor_bank' => $this->consignor_bank,
            'consignee_name' => $this->consignee_name,
            'consignee_address_1' => $this->consignee_address_1,
            'consignee_address_2' => $this->consignee_address_2,
            'consignee_tax_number' => $this->consignee_tax_number,
            'due_date' => $this->due_date,
            'invoiced_date' => $this->invoiced_date,
            'deferral_invoice' => $this->deferral_invoice,
            'was_paid' => $this->was_paid,
            'days_left_to_pay' => $this->days_left_to_pay,
            'invoice_value' => $this->invoice_value,
            'date_last_emailed' => $this->date_last_emailed
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getIsB2BClient() {
        return $this->is_b2b_client;
    }

    public function getDocumentNumber() {
        return $this->document_number;
    }

    public function getInvoiceNumber() {
        return $this->invoice_number;
    }

    public function getIdClient() {
        return $this->id_client;
    }

    public function getConsignorName() {
        return $this->consignor_name;
    }

    public function getConsignorPhone() {
        return $this->consignor_phone;
    }

    public function getConsignorAddress1() {
        return $this->consignor_address_1;
    }

    public function getConsignorAddress2() {
        return $this->consignor_address_2;
    }

    public function getConsignorTaxNumber() {
        return $this->consignor_tax_number;
    }

    public function getConsignorBank() {
        return $this->consignor_bank;
    }

    public function getConsigneeName() {
        return $this->consignee_name;
    }

    public function getConsigneeAddress1() {
        return $this->consignee_address_1;
    }

    public function getConsigneeAddress2() {
        return $this->consignee_address_2;
    }

    public function getConsigneeTaxNumber() {
        return $this->consignee_tax_number;
    }

    public function getDueDate() {
        return $this->due_date;
    }

    public function getInvoicedDate() {
        return $this->invoiced_date;
    }

    public function getDeferralInvoice() {
        return $this->deferral_invoice;
    }

    public function getWasPaid() {
        return $this->was_paid;
    }

    public function getDaysLeftToPay() {
        return $this->days_left_to_pay;
    }

    public function getInvoiceValue() {
        return $this->invoice_value;
    }

    public function getDateLastEmailed() {
        return $this->date_last_emailed;
    }
}
