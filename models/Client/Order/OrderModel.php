<?php

namespace App\User\Models\Client;

use App\User\Models\ClientModel;
use App\User\Models\ClientOrderProductModel;

class OrderModel implements \JsonSerializable
{

    private $id;
    private $id_shop;
    private $id_transaction;
    private $comment;
    private $pick_up_datetime;
    private $id_order_status;
    private $id_accepting_employee;
    private $id_issuing_employee;
    private $accepting_timestamp;
    private $completion_timestamp;
    private $issuing_timestamp;
    private $non_collection_id_reason;
    private $non_collection_comment;
    private $transaciton_ticket_key;
    private $id_payment_type;
    private $total_order_value;
    private $accepting_employee_display_name;
    private $issuing_employee_display_name;
    private $deferral_payment;
    private $po_hash;

    private ?ClientModel $client;
    private array $products = [];

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_transaction = $data['id_transaction'] ?? null;
        $this->comment = $data['comment'] ?? null;
        $this->pick_up_datetime = $data['pick_up_datetime'] ?? null;
        $this->id_order_status = $data['id_order_status'] ?? null;
        $this->id_accepting_employee = $data['id_accepting_employee'] ?? null;
        $this->id_issuing_employee = $data['id_issuing_employee'] ?? null;
        $this->accepting_timestamp = $data['accepting_timestamp'] ?? null;
        $this->completion_timestamp = $data['completion_timestamp'] ?? null;
        $this->issuing_timestamp = $data['issuing_timestamp'] ?? null;
        $this->non_collection_id_reason = $data['non_collection_id_reason'] ?? null;
        $this->non_collection_comment = $data['non_collection_comment'] ?? null;
        $this->transaciton_ticket_key = $data['transaction_ticket_key'] ?? null;
        $this->id_payment_type = $data['id_payment_type'] ?? null;
        $this->accepting_employee_display_name = $data['accepting_employee_display_name'] ?? null;
        $this->issuing_employee_display_name = $data['issuing_employee_display_name'] ?? null;
        $this->deferral_payment = $data['deferral_payment'] ?? null;
        $this->po_hash = $data['po_hash'] ?? null;

        $this->client = $data['client'] ?? null;

        if (isset($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $productData) {
                if (!$productData instanceof ClientOrderProductModel) {
                    $product = new ClientOrderProductModel($productData);
                } else {
                    $product = $productData;
                }
                $this->products[] = $product;
                $this->total_order_value += $product->getTotalGrossValueAfterDiscount();
            }
        }
    }

    public static function fromArray(array $data): self
    {
        $client = isset($data['client']) ? new ClientModel($data['client']) : null;
        $data['client'] = $client;


        if (isset($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $key => $productData) {
                $data['products'][$key] = new ClientOrderProductModel($productData);
            }
        } else {
            $data['products'] = [];
        }


        return new self($data);
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'client' => $this->client,
            'id_transaction' => $this->id_transaction,
            'comment' => $this->comment,
            'pick_up_datetime' => $this->pick_up_datetime,
            'id_order_status' => $this->id_order_status,
            'id_accepting_employee' => $this->id_accepting_employee,
            'id_issuing_employee' => $this->id_issuing_employee,
            'accepting_timestamp' => $this->accepting_timestamp,
            'completion_timestamp' => $this->completion_timestamp,
            'issuing_timestamp' => $this->issuing_timestamp,
            'products' => $this->products,
            'non_collection_id_reason' => $this->non_collection_id_reason,
            'non_collection_comment' => $this->non_collection_comment,
            'transaciton_ticket_key' => $this->transaciton_ticket_key,
            'id_payment_type' => $this->id_payment_type,
            'total_order_value' => $this->total_order_value,
            'accepting_employee_display_name' => $this->accepting_employee_display_name,
            'issuing_employee_display_name' => $this->issuing_employee_display_name,
            'deferral_payment' => $this->deferral_payment,
            'po_hash' => $this->po_hash,
        ];
    }

    // Gettery (bez id_client i client_name)

    public function getId()
    {
        return $this->id;
    }

    public function getIdShop()
    {
        return $this->id_shop;
    }

    public function getClient(): ClientModel
    {
        return $this->client;
    }

    public function getIdTransaction()
    {
        return $this->id_transaction;
    }

    public function getComment()
    {
        return $this->comment;
    }

    public function getPickUpDatetime()
    {
        return $this->pick_up_datetime;
    }

    public function getIdOrderStatus()
    {
        return $this->id_order_status;
    }

    public function getIdAcceptingEmployee()
    {
        return $this->id_accepting_employee;
    }

    public function getIdIssuingEmployee()
    {
        return $this->id_issuing_employee;
    }

    public function getAcceptingTimestamp()
    {
        return $this->accepting_timestamp;
    }

    public function getCompletionTimestamp()
    {
        return $this->completion_timestamp;
    }

    public function getIssuingTimestamp()
    {
        return $this->issuing_timestamp;
    }


    public function isDeferralPayment()
    {
        return $this->deferral_payment;
    }

    public function getProducts()
    {
        return $this->products;
    }

    public function getNonCollectionIdReason()
    {
        return $this->non_collection_id_reason;
    }

    public function getNonCollectionComment()
    {
        return $this->non_collection_comment;
    }

    public function getTransacitonTicketKey()
    {
        return $this->transaciton_ticket_key;
    }

    public function getIdPaymentType()
    {
        return $this->id_payment_type;
    }

    public function getTotalOrderValue()
    {
        return $this->total_order_value;
    }

    public function getCurrency()
    {
        return APP_CURRENCY_SYMBOL;
    }

    public function getAcceptingEmployeeDisplayName()
    {
        return $this->accepting_employee_display_name;
    }


    public function getPOHash()
    {
        return $this->po_hash;
    }

    public function getIssuingEmployeeDisplayName()
    {
        return $this->issuing_employee_display_name;
    }
}
