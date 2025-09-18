<?php
namespace App\User\Models;

use App\User\Models\Product\ProductPackageModel;

class ProductPackageCalculationModel extends ProductPackageModel {
    private float $cost_net;
    private float $cost_gross;

    public function __construct(array $data) {
        parent::__construct($data);
        $this->cost_net = $data['cost_net'] ?? null;
        $this->cost_gross = $data['cost_gross'] ?? null;
    }

    public function getCostNet() {
        return number_format($this->cost_net, 2, '.', '');
    }

    public function getCostGross() {
        return number_format($this->cost_gross, 2, '.', '');
    }

}