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
    private $sending_email_date;
    private $supplier_name;
    private $approximate_value_net;
    private $products = [];

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_supplier = $data['id_supplier'] ?? null;
        $this->order_date = $data['order_date'] ?? null;
        $this->expected_date = $data['expected_date'] ?? null;
        $this->delivered_on = $data['delivered_on'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->sending_email_date = $data['sending_email_date'] ?? null;
        $this->supplier_name = $data['supplier_name'] ?? null;
        $this->approximate_value_net = $data['approximate_value_net'] ?? null;

        if (isset($data['products']) && !empty($data['products'])) {
            foreach ($data['products'] as $product) {
                $this->products[] = new OrderItemModel($product);
            }
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'id_supplier' => $this->id_supplier,
            'order_date' => $this->order_date,
            'expected_date' => $this->expected_date,
            'delivered_on' => $this->delivered_on,
            'status' => $this->status,
            'sending_email_date' => $this->sending_email_date,
            'supplier_name' => $this->supplier_name,
            'approximate_value_net' => $this->approximate_value_net
        ];
    }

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

    public function getApproximateValueNet()
    {
        return $this->approximate_value_net;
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