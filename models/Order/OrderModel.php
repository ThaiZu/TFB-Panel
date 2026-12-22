<?php

namespace App\User\Models\Material;


class OrderModel implements \JsonSerializable
{
    private $id;
    private $id_shop;
    private $id_supplier;
    private $order_date;
    private $expected_date;
    private $delivered_on;
    private $status;
    private ?string $erpProgress = null;
    private $sending_email_date;
    private $supplier_name;
    private $integrated_supplier;
    private $approximate_value_net;
    private $rabbitmq_send_attempts;
    private $rabbitmq_last_send_at;
    private $rabbitmq_send_status;
    private $rabbitmq_acknowledged_at;

    private $order_key;
    private $order_batch_key;
    private $batch_index;
    private $proforma_status;
    private $proforma_uuid;
    private $proforma_received_at;
    private $supplier_fulfillment_status;
    private $logistics_status;
    private $planned_delivery_date;
    private $supplier_fulfillment_version;
    private $supplier_fulfillment_changed;

    private int $shipment_revision=0;
    private ?array $grouped = null;

    public function getGrouped(): ?array
    {
        return $this->grouped;
    }

    protected $products = [];

    public function __construct(array $data)
    {
        $this->hydrate($data);
    }

    protected function hydrate(array $data): void
    {
        $this->grouped = $data['grouped'] ?? null;
        if ($this->grouped !== null) {
            $delivery = $this->grouped['delivery'];
            $number = (string)$delivery['wdt_number'];
            $type = (string)$delivery['document_type'];
            $this->grouped['delivery']['label'] = str_starts_with(strtoupper($number), $type)
                ? $number : $type.' '.$number;
        }
        $this->shipment_revision=(int)($data['shipment_revision'] ?? 0);
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_supplier = $data['id_supplier'] ?? null;
        $this->order_date = $data['order_date'] ?? null;
        $this->expected_date = $data['in_transit_expected_date'] ?? $data['expected_date'] ?? null;
        $this->delivered_on = $data['delivered_on'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->erpProgress = $data['erp_progress'] ?? null;
        $this->sending_email_date = $data['sending_email_date'] ?? null;
        $this->supplier_name = $data['supplier_name'] ?? null;
        $this->integrated_supplier = $data['integrated_supplier'] ?? null;
        $this->approximate_value_net = $data['approximate_value_net'] ?? null;
        $this->rabbitmq_send_attempts = $data['rabbitmq_send_attempts'] ?? null;
        $this->rabbitmq_last_send_at = $data['rabbitmq_last_send_at'] ?? null;
        $this->rabbitmq_send_status = $data['rabbitmq_send_status'] ?? null;
        $this->rabbitmq_acknowledged_at = $data['rabbitmq_acknowledged_at'] ?? null;
        $this->order_key = $data['order_key'] ?? null;
        $this->order_batch_key = $data['order_batch_key'] ?? null;
        $this->batch_index = $data['batch_index'] ?? null;
        $this->proforma_status = $data['proforma_status'] ?? null;
        $this->proforma_uuid = $data['proforma_uuid'] ?? null;
        $this->proforma_received_at = $data['proforma_received_at'] ?? null;
        $this->supplier_fulfillment_status = $data['supplier_fulfillment_status'] ?? null;
        $this->logistics_status = $data['logistics_status'] ?? ($data['status'] ?? null);
        $this->planned_delivery_date = $data['planned_delivery_date'] ?? null;
        $this->supplier_fulfillment_version = $data['supplier_fulfillment_version'] ?? ($data['version'] ?? null);
        $this->supplier_fulfillment_changed = $data['supplier_fulfillment_changed'] ?? ($data['has_supplier_changes'] ?? null);


        if (isset($data['products']) && !empty($data['products'])) {
            foreach ($data['products'] as $product) {
                $this->products[] = $this->createProductModel($product);
            }
        }
    }

    protected function createProductModel(array $product): mixed
    {
        return new OrderItemModel($product);
    }

    public function getErpProgress(): ?string
    {
        if ($this->status !== 'NEW' || in_array($this->supplier_fulfillment_status, ['REJECTED','CANCELLED'], true)) {
            return null;
        }
        return in_array($this->erpProgress, ['PREPARING','READY'], true) ? $this->erpProgress : null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'grouped' => $this->grouped,
            'id_shop' => $this->id_shop,
            'id_supplier' => $this->id_supplier,
            'order_date' => $this->order_date,
            'expected_date' => $this->expected_date,
            'delivered_on' => $this->delivered_on,
            'status' => $this->status,
            'sending_email_date' => $this->sending_email_date,
            'supplier_name' => $this->supplier_name,
            'integrated_supplier' => $this->integrated_supplier,
            'approximate_value_net' => $this->approximate_value_net,
            'rabbitmq_send_attempts' => $this->rabbitmq_send_attempts,
            'rabbitmq_last_send_at' => $this->rabbitmq_last_send_at,
            'rabbitmq_send_status' => $this->rabbitmq_send_status,
            'rabbitmq_acknowledged_at' => $this->rabbitmq_acknowledged_at,
            'order_key' => $this->order_key,
            'order_batch_key' => $this->order_batch_key,
            'batch_index' => $this->batch_index,
            'proforma_status' => $this->proforma_status,
            'proforma_uuid' => $this->proforma_uuid,
            'proforma_received_at' => $this->proforma_received_at,
            'supplier_fulfillment_status' => $this->supplier_fulfillment_status,
            'logistics_status' => $this->logistics_status,
            'planned_delivery_date' => $this->planned_delivery_date,
            'supplier_fulfillment_version' => $this->supplier_fulfillment_version,
            'supplier_fulfillment_changed' => $this->supplier_fulfillment_changed,
            'products' => $this->products
        ];
    }

    public function getShipmentRevision(): int { return $this->shipment_revision; }

    public function getId()
    {
        return $this->id;
    }

    public function getIdShop()
    {
        return $this->id_shop;
    }

    public function getIdSupplier()
    {
        return $this->id_supplier;
    }

    public function getOrderDate()
    {
        return $this->order_date;
    }

    public function getExpectedDate()
    {
        return $this->expected_date;
    }

    public function getDeliveredOnDate()
    {
        return $this->delivered_on;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getSendingEmailDate()
    {
        return $this->sending_email_date;
    }

    public function getSupplierName()
    {
        return $this->supplier_name;
    }

    public function integratedSupplier()
    {
        return $this->integrated_supplier;
    }

    public function getApproximateValueNet()
    {
        return $this->approximate_value_net;
    }

    public function getRabbitmqSendAttempts()
    {
        return $this->rabbitmq_send_attempts;
    }

    public function getRabbitmqLastSendAt()
    {
        return $this->rabbitmq_last_send_at;
    }

    public function getRabbitmqSendStatus()
    {
        return $this->rabbitmq_send_status;
    }

    public function getRabbitmqAcknowledgedAt()
    {
        return $this->rabbitmq_acknowledged_at;
    }

    public function getProformaStatus()
    {
        return $this->proforma_status;
    }

    public function getOrderKey()
    {
        return $this->order_key;
    }

    public function getOrderBatchKey(): ?string
    {
        return $this->order_batch_key;
    }

    public function getBatchIndex(): ?int
    {
        return $this->batch_index !== null ? (int) $this->batch_index : null;
    }

    /**
     * Zwraca true gdy zamówienie jest częścią grupy split.
     * W kolejnej iteracji liczba partii będzie można odczytać przez getByBatchKey() w API.
     */
    public function isSplitOrder(): bool
    {
        return $this->order_batch_key !== null;
    }

    public function getProformaUuid()
    {
        return $this->proforma_uuid;
    }

    public function getProformaReceivedAt()
    {
        return $this->proforma_received_at;
    }

    public function getSupplierFulfillmentStatus(): ?string
    {
        return $this->supplier_fulfillment_status;
    }

    public function getLogisticsStatus(): ?string
    {
        return $this->logistics_status;
    }

    public function getPlannedDeliveryDate(): ?string
    {
        return $this->planned_delivery_date;
    }

    public function getSupplierFulfillmentVersion(): ?int
    {
        return $this->supplier_fulfillment_version !== null ? (int) $this->supplier_fulfillment_version : null;
    }

    public function hasSupplierFulfillmentChanges(): bool
    {
        return (bool) $this->supplier_fulfillment_changed;
    }

    public function getProducts()
    {
        return $this->products;
    }

    public function sortProducts($param = 'id', $direction = 'asc')
    {
        usort($this->products, function ($a, $b) use ($param, $direction) {
            // skonstruuj nazwę metody gettera, np. "getMaterialName"
            $method = 'get' . str_replace(' ', '', ucwords(str_replace('_', ' ', $param)));

            $valA = method_exists($a, $method) ? $a->$method() : null;
            $valB = method_exists($b, $method) ? $b->$method() : null;

            if ($direction === 'asc') {
                return $valA <=> $valB;
            } else {
                return $valB <=> $valA;
            }
        });
    }
}