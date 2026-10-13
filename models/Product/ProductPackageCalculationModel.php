<?php
namespace App\User\Models;

use App\User\Models\Product\ProductPackageModel;

class ProductPackageCalculationModel extends ProductPackageModel {
    private array $costDetails;
    public function isCostComplete(): bool { return (bool)($this->costDetails['cost_complete']??false); }
    public function usesReferencePrice(): bool { return (bool)($this->costDetails['uses_reference_price']??false); }
    public function getMissingMaterials(): array { return $this->costDetails['missing_materials']??[]; }
    public function getConfigurationErrors(): array { return $this->costDetails['configuration_errors']??[]; }
    private float $cost_net;
    private float $cost_gross;

    public function __construct(array $data) {
        parent::__construct($data);
        $this->costDetails=$data;
        $this->cost_net = $data['cost_net'] ?? 0;
        $this->cost_gross = $data['cost_gross'] ?? 0;
    }

    public function getCostNet() {
        return number_format($this->cost_net, 2, '.', '');
    }

    public function getCostGross() {
        return number_format($this->cost_gross, 2, '.', '');
    }

}
