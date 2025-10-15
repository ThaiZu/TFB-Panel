<?php
namespace App\User\Models\Material;

class InTransitOrderModel extends OrderModel
{

    protected function createProductModel(array $product): mixed
    {
        return new InTransitOrderItemModel($product);
    }
}