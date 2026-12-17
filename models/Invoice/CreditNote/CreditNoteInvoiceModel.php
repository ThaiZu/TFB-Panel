<?php
namespace App\User\Models\Invoice\CreditNote;

use JsonSerializable;

class CreditNoteInvoiceModel implements JsonSerializable
{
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
    private $date_of_payment;
    private $date_last_emailed;

    private $reference_comment;

    private $invoice_type;
    private $correction_number;
    private $id_original_invoice;
    private $correction_reason;

    private $currency;

    // extra fields (u Ciebie były w JSON):
    private $peppol_status;
    private $was_sent_peppol;
    private $peppol_phase;
    private $peppol_response;
    private $peppol_validation_code;
    private $peppol_future_code;
    private $peppol_provider_code;
    private $peppol_error;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }

    // GETTERS – możesz później nazwać jak chcesz
    public function getId() { return $this->id; }
    public function getIdShop() { return $this->id_shop; }
    public function getIsB2bClient() { return $this->is_b2b_client; }

    public function getDocumentNumber() { return $this->document_number; }
    public function getInvoiceNumber() { return $this->invoice_number; }
    public function getReferenceComment() { return $this->reference_comment; }

    public function getConsignorName() { return $this->consignor_name; }
    public function getConsignorPhone() { return $this->consignor_phone; }
    public function getConsignorAddress1() { return $this->consignor_address_1; }
    public function getConsignorAddress2() { return $this->consignor_address_2; }
    public function getConsignorTaxNumber() { return $this->consignor_tax_number; }
    public function getConsignorBank() { return $this->consignor_bank; }

    public function getConsigneeName() { return $this->consignee_name; }
    public function getConsigneeAddress1() { return $this->consignee_address_1; }
    public function getConsigneeAddress2() { return $this->consignee_address_2; }
    public function getConsigneeTaxNumber() { return $this->consignee_tax_number; }

    public function getDueDate() { return $this->due_date; }
    public function getInvoicedDate() { return $this->invoiced_date; }
    public function getCurrency() { return $this->currency; }
}
