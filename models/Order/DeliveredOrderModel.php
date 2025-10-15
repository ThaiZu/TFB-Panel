<?php
namespace App\User\Models\Material;

class DeliveredOrderModel extends OrderModel implements \JsonSerializable
{

    protected function createProductModel(array $product): mixed
    {
        return new DeliveredOrderItemModel($product);
    }

    public function getTotalOrderValue()
    {
        $total = 0.00;

        if (!empty($this->products)) {
            foreach ($this->products as $product) {
                $total += $product->getTotalOrderedPriceNet();
            }
        }
        return $total;
    }

    public function jsonSerialize(): mixed
    {
        return array_merge(parent::jsonSerialize(), [
            'total_order_value' => $this->getTotalOrderValue(),
        ]);
    }
}