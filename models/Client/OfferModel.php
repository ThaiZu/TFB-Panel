<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class OfferModel implements \JsonSerializable{

    private $id;
    private $id_shop;
    private $name;
    private $description;
    private $id_client;
    private $in_store_pickup;
    private $delivery_street;
    private $delivery_zip;
    private $delivery_city;
    private $delivery_cost;
    private $conditions;
    private $event_day;
    private $realised;
    private $active;
    private $status;
    private $create_timestamp;

    private $products = [];
    private ClientModel $client;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->id_client = $data['id_client'] ?? null;
        $this->in_store_pickup = $data['in_store_pickup'] ?? null;
        $this->delivery_street = $data['delivery_street'] ?? null;
        $this->delivery_zip = $data['delivery_zip'] ?? null;
        $this->delivery_city = $data['delivery_city'] ?? null;
        $this->delivery_cost = $data['delivery_cost'] ?? null;
        $this->conditions = $data['conditions'] ?? null;
        $this->event_day = $data['event_day'] ?? null;
        $this->realised = $data['realised'] ?? null;
        $this->active = $data['active'] ?? null;
        $this->status = $data['status'] ?? null;
        $this->create_timestamp = $data['create_timestamp'] ?? null;

        if (isset($data['products'])) {
            foreach ($data['products'] as $product) {
                $this->products[] = new OfferProductModel($product);
            }
        }

        if(isset($data['client'])){
            $this->client = new ClientModel($data['client']);
        } else {
            $this->client = new ClientModel([]);
        }

    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'name' => $this->name,
            'description' => $this->description,
            'id_client' => $this->id_client,
            'in_store_pickup' => $this->in_store_pickup,
            'delivery_street' => $this->delivery_street,
            'delivery_zip' => $this->delivery_zip,
            'delivery_city' => $this->delivery_city,
            'delivery_cost' => $this->delivery_cost,
            'conditions' => $this->conditions,
            'event_day' => $this->event_day,
            'realised' => $this->realised,
            'active' => $this->active,
            'status' => $this->status,
            'create_timestamp' => $this->create_timestamp
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getName() {
        return $this->name;
    }

    public function getDescription() {
        return $this->description;
    }

    public function getIdClient() {
        return $this->id_client;
    }

    public function getInStorePickup() {
        return $this->in_store_pickup;
    }

    public function getDeliveryStreet() {
        return $this->delivery_street;
    }

    public function getDeliveryZip() {
        return $this->delivery_zip;
    }

    public function getDeliveryCity() {
        return $this->delivery_city;
    }

    public function getDeliveryCost() {
        return $this->delivery_cost;
    }

    public function getConditions() {
        return $this->conditions;
    }

    public function getEventDay() {
        return $this->event_day;
    }

    public function getRealised() {
        return $this->realised;
    }

    public function getActive() {
        return $this->active;
    }

    public function getStatus() {
        return $this->status;
    }

    public function getCreateTimestamp() {
        return $this->create_timestamp;
    }

    public function getProducts() {
        return $this->products;
    }

    public function getClient() {
        return $this->client;
    }

    public function getOfferValue()
    {
        $total = 0.00;

        if(!empty($this->products)){
            foreach ($this->products as $product) {
                $total += $product->getFinalTotalPrice();
            }
        }

        return $total;
    }
}
