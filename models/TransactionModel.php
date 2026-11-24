<?php
namespace App\User\Models;

/**
 * Model dla transakcji
 */
class TransactionModel implements \JsonSerializable {
    private $id;
    private $ticket_key;
    private $id_shop;
    private $id_device;
    private $id_client;
    private $client_name;
    private $is_client_b2b;
    private $id_voucher;
    private $total_gross_amount_after_discount;
    private $tax_amount_after_discount;
    private $discount_total_value;
    private $id_employee;
    private $will_be_invoiced;
    private bool $webshop_invoice_request;
    private $id_invoice;
    private $deferral_payment;
    private $id_payment_type;
    private $insert_timestamp;
    private $insert_time;
    private $remark;
    private $po_hash;
    private $order_transaction;
    private $id_order;
    private $products = [];
    private $correction_flags = [];
    private $correction_summary = [];

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->ticket_key = $data['ticket_key'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_device = $data['id_device'] ?? null;
        $this->id_client = $data['id_client'] ?? null;
        $this->is_client_b2b = $data['is_client_b2b'] ?? null;
        $this->id_voucher = $data['id_voucher'] ?? null;
        $this->total_gross_amount_after_discount = $data['total_gross_amount_after_discount'] ?? null;
        $this->tax_amount_after_discount = $data['tax_amount_after_discount'] ?? null;
        $this->discount_total_value = $data['discount_total_value'] ?? null;
        $this->id_employee = $data['id_employee'] ?? null;
        $this->will_be_invoiced = $data['will_be_invoiced'] ?? null;
        $this->webshop_invoice_request = (bool)($data['webshop_invoice_request'] ?? false);
        $this->id_invoice = $data['id_invoice'] ?? null;
        $this->deferral_payment = $data['deferral_payment'] ?? null;
        $this->id_payment_type = $data['id_payment_type'] ?? null;
        $this->insert_timestamp = $data['insert_timestamp'] ?? null;
        $this->client_name = $data['client_name'] ?? null;
        $this->insert_time = getSplittedTimestamp($data['insert_timestamp'])['time'];
        $this->remark = $data['remark'] ?? null;
        $this->order_transaction = $data['order_transaction'] ?? null;
        $this->po_hash = $data['po_hash'] ?? null;
        $this->id_order = $data['id_order'] ?? null;

        $this->correction_flags = [
            'has_corrections' => (bool)($data['has_corrections'] ?? false),
            'is_fully_corrected' => (bool)($data['is_fully_corrected'] ?? false),
        ];
        $this->correction_summary = [
            'corrections_count' => (int)($data['corrections_count'] ?? 0),
            'active_corrections_count' => (int)($data['active_corrections_count'] ?? 0),
        ];

        if(isset($data['products']) && !empty($data['products'])){
            foreach ($data['products'] as $productData) {

                $this->products[] = new TransactionProductModel($productData);
            }
        }
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'ticket_key' => $this->ticket_key,
            'id_shop' => $this->id_shop,
            'id_device' => $this->id_device,
            'id_client' => $this->id_client,
            'is_client_b2b' => $this->is_client_b2b,
            'id_voucher' => $this->id_voucher,
            'total_gross_amount_after_discount' => $this->total_gross_amount_after_discount,
            'tax_amount_after_discount' => $this->tax_amount_after_discount,
            'discount_total_value' => $this->discount_total_value,
            'id_employee' => $this->id_employee,
            'will_be_invoiced' => $this->will_be_invoiced,
            'webshop_invoice_request' => $this->webshop_invoice_request,
            'id_invoice' => $this->id_invoice,
            'deferral_payment' => $this->deferral_payment,
            'id_payment_type' => $this->id_payment_type,
            'insert_timestamp' => $this->insert_timestamp,
            'insert_time' => $this->insert_time,
            'client_name' => $this->client_name,
            'remark' => $this->remark,
            'products' => $this->products,
            'order_transaction' => $this->order_transaction,
            'po_hash' => $this->po_hash,
            'id_order' => $this->id_order,
            'correction_flags' => $this->correction_flags,
            'correction_summary' => $this->correction_summary,
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getTicketKey() {
        return $this->ticket_key;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getIdDevice() {
        return $this->id_device;
    }

    public function getIsClientB2B() {
        return $this->is_client_b2b;
    }

    public function getIdClient() {
        return $this->id_client;
    }

    public function getIdVoucher() {
        return $this->id_voucher;
    }

    public function getTotalGrossAmountAfterDiscount() {
        return $this->total_gross_amount_after_discount;
    }

    public function getTaxAmountAfterDiscount() {
        return $this->tax_amount_after_discount;
    }

    public function getDiscountTotalValue() {
        return $this->discount_total_value;
    }

    public function getIdEmployee() {
        return $this->id_employee;
    }

    public function getWillBeInvoice() {
        return $this->will_be_invoiced;
    }

    public function getIdInvoice() {
        return $this->id_invoice;
    }

    public function getDeferralPayment() {
        return $this->deferral_payment;
    }

    public function getIdPaymentType() {
        return $this->id_payment_type;
    }

    public function getInsertTimestamp() {
        return $this->insert_timestamp;
    }

    public function getClientName() {
        return $this->client_name;
    }

    public function getRemark() {
        return $this->remark;
    }

    public function getProducts() {
        return $this->products;
    }

    public function getPOHash() {
        return $this->po_hash;
    }

    public function isOrderTransaction()
    {
        return $this->order_transaction;
    }

    public function getIdOrder()
    {
        return $this->id_order;
    }

}