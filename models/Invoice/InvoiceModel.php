<?php
namespace App\User\Models;

use App\User\Models\Invoice\InvoiceGroupedProductModel;
use App\User\Models\Invoice\InvoiceProductModel;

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
    private $invoice_value_after_corrections;
    private $date_last_emailed;
    private $reference_comment;
    private $invoice_type;
    private $correction_number;
    private $id_original_invoice;
    private $was_sent_peppol;
    private $peppol_status;
    private bool $issued_immutable;
    private $peppol_phase;
    private $peppol_response;
    private $peppol_validation_code;
    private $peppol_future_code;
    private $peppol_provider_code;
    private $peppol_error;
    private $total_gross;
    private $total_tax;
    private $total_net;

    private array $products = [];
    private array $grouped_products = [];
    private array $after_corrections_products = [];
    private array $corrections = [];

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
        $this->invoice_value_after_corrections = $data['invoice_value_after_corrections'] ?? null;
        $this->date_last_emailed = $data['date_last_emailed'] ?? null;
        $this->reference_comment = $data['reference_comment'] ?? null;
        $this->invoice_type = $data['invoice_type'] ?? null;
        $this->correction_number = $data['correction_number'] ?? null;
        $this->id_original_invoice = $data['id_original_invoice'] ?? null;
        $this->was_sent_peppol = $data['was_sent_peppol'] ?? null;
        $this->issued_immutable = !empty($data['issued_immutable']);
        $this->peppol_status = $data['peppol_status'] ?? null;
        $this->peppol_phase = $data['peppol_phase'] ?? null;
        $this->peppol_response = $data['peppol_response'] ?? null;
        $this->peppol_validation_code = $data['peppol_validation_code'] ?? null;
        $this->peppol_future_code = $data['peppol_future_code'] ?? null;
        $this->peppol_provider_code = $data['peppol_provider_code'] ?? null;
        $this->peppol_error = $data['peppol_error'] ?? null;
        $this->total_gross = $data['total_gross'] ?? null;
        $this->total_tax = $data['total_tax'] ?? null;
        $this->total_net = $data['total_net'] ?? null;

        $this->products = $data['products'] ?? [];
        $this->grouped_products = $data['grouped_products'] ?? [];
        $this->after_corrections_products = $data['after_corrections_products'] ?? [];
        $this->corrections = $data['corrections'] ?? [];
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
            'invoice_value_after_corrections' => $this->invoice_value_after_corrections,
            'date_last_emailed' => $this->date_last_emailed,
            'reference_comment' => $this->reference_comment,
            'invoice_type' => $this->invoice_type,
            'correction_number' => $this->correction_number,
            'id_original_invoice' => $this->id_original_invoice,
            'was_sent_peppol' => $this->was_sent_peppol,
            'issued_immutable' => $this->issued_immutable,
            'peppol_status' => $this->peppol_status,
            'peppol_phase' => $this->peppol_phase,
            'peppol_response' => $this->peppol_response,
            'peppol_validation_code' => $this->peppol_validation_code,
            'peppol_future_code' => $this->peppol_future_code,
            'peppol_provider_code' => $this->peppol_provider_code,
            'peppol_error' => $this->peppol_error,
            'corrections' => $this->corrections,
            'total_gross' => $this->total_gross,
            'total_tax' => $this->total_tax,
            'total_net' => $this->total_net,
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

    public function getInvoiceValueAfterCorrections() {
        return $this->invoice_value_after_corrections;
    }

    public function getDateLastEmailed() {
        return $this->date_last_emailed;
    }

    public function getReferenceComment()
    {
        return $this->reference_comment;
    }

    public function getInvoiceType()
    {
        return $this->invoice_type;
    }

    public function getCorrectionNumber()
    {
        return $this->correction_number;
    }

    public function getIdOriginalInvoice()
    {
        return $this->id_original_invoice;
    }

    public function getProducts()
    {
        return $this->products;
    }

    public function getGroupedProducts()
    {
        return $this->grouped_products;
    }

    public function getAfterCorrectionsProducts()
    {
        return $this->after_corrections_products;
    }

    public function wasSentPeppol()
    {
        return $this->was_sent_peppol;
    }

    public function getPeppolStatus()
    {
        return $this->peppol_status;
    }

    public function getPeppolError()
    {
        return $this->peppol_error;
    }

    public function getCorrections()
    {
        return $this->corrections;
    }

    public function getTotalTaxBeforeCorrections()
    {
        return $this->total_tax;
    }

    public function getTotalNetBeforeCorrections()
    {
        return $this->total_net;
    }


    public function getTotalGrossBeforeCorrections()
    {
        return $this->total_gross;

//        $total = 0;
//        foreach ($this->products as $product) {
//            $total += $product->getTotalGrossValueAfterDiscount();
//        }
//        return number_format($total, 2, '.', '');
    }

    public function getCurrentTotalGross()
    {
        $total = 0;
        foreach ($this->after_corrections_products as $product) {
            $total += $product->getTotalGrossValueAfterDiscount();
        }
        return number_format($total, 2, '.', '');
    }

    public static function fromArray(array $invoice, array $afterCorrectionsProducts = [], array $corrections = []): InvoiceModel
    {
        if(!empty($invoice['products'])){
            $invoice['products'] = array_map(fn($p) => new InvoiceProductModel($p), $invoice['products']);
        }

        if(!empty($invoice['grouped_products'])){
            foreach ($invoice['grouped_products'] as $groupedProductData) {
                $invoice['grouped_products'][] = new InvoiceGroupedProductModel($groupedProductData);
            }
        }

        if(!empty($afterCorrectionsProducts['grouped_products'])) {
            foreach ($afterCorrectionsProducts['grouped_products'] as $productData) {
                $invoice['after_corrections_products'][] = new InvoiceGroupedProductModel($productData);
            }
        }

        if(!empty($corrections)){
            $invoice['corrections'] = array_map(fn($c) => InvoiceModel::fromArray($c), $corrections);
        }

        return new InvoiceModel($invoice);
    }


}
