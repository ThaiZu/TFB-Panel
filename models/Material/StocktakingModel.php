<?php

namespace App\User\Models;

/**
 * Model dla produktów
 */
class StocktakingModel implements \JsonSerializable
{
    private $id;
    private $type;
    private $id_shop;
    private $id_employee;
    private ?EmployeeModel $employee;
    private $created_at;
    private $updated_at;
    private $estimated_value_net;
    private $estimated_value_gross;
    private array $items = [];
    private array $summary_items = [];

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_employee = $data['id_employee'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        $this->employee = $data['employee'] ?? null;
        $this->estimated_value_net = $data['estimated_value_net'] ?? null;
        $this->estimated_value_gross = $data['estimated_value_gross'] ?? null;
        $this->items = $data['items'] ?? [];
        $this->summary_items = $data['summary_items'] ?? [];
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'id_shop' => $this->id_shop,
            'id_employee' => $this->id_employee,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'estimated_value_net' => $this->estimated_value_net,
            'estimated_value_gross' => $this->estimated_value_gross,
            'employee' => $this->employee,
            'items' => $this->items,
            'summary_items' => $this->summary_items
        ];
    }

    // Gettery

    public function getId()
    {
        return $this->id;
    }
    public function getType()
    {
        return $this->type;
    }
    public function getIdShop()
    {
        return $this->id_shop;
    }
    public function getIdEmployee()
    {
        return $this->id_employee;
    }
    public function getCreatedDate()
    {
        return $this->created_at;
    }
    public function getEmployee() : ?EmployeeModel
    {
        return $this->employee;
    }
    public function getEstimatedValueNet()
    {
        return $this->estimated_value_net;
    }
    public function getEstimatedValueGross()
    {
        return $this->estimated_value_gross;
    }

    public function getItems()
    {
        return $this->items;
    }

    public function getSummaryItems()
    {
        return $this->summary_items;
    }
    public static function fromArray(array $data): self
    {
        $data['employee'] = isset($data['employee']) && is_array($data['employee'])
            ? new EmployeeModel($data['employee'])
            : null;
        $data['items'] = isset($data['items']) && is_array($data['items'])
            ? array_map(fn($item) => StocktakingItemModel::fromArray($item), $data['items'])
            : [];
        $data['summary_items'] = isset($data['summary_items']) && is_array($data['summary_items'])
            ? array_map(fn($item) => StocktakingSummaryItemModel::fromArray($item), $data['summary_items'])
            : [];

        return new self($data);
    }


}
