<?php

namespace App\User\Models\Demands;

/**
 * DemandNewProductModel - New product request details
 * Related to: demand.type = 'NEW_PRODUCT'
 * Table: demand_new_product
 */
class DemandNewProductModel
{
    private ?int    $id;
    private ?int    $demandId;
    private ?string $productName;
    private ?string $category;
    private ?string $productDescription;
    private ?string $expectedVolume;
    private ?float  $estimatedPriceGross;
    private ?string $contextMotivation;

    public function __construct(array $data)
    {
        $this->id                  = $data['id']                 ?? null;
        $this->demandId            = $data['demand_id']          ?? null;
        $this->productName         = $data['product_name']       ?? null;
        $this->category            = $data['category']           ?? null;
        $this->productDescription  = $data['product_description'] ?? null;
        $this->expectedVolume      = $data['expected_volume']    ?? null;
        $this->estimatedPriceGross = isset($data['estimated_price_gross'])
                                        ? (float)$data['estimated_price_gross']
                                        : null;
        $this->contextMotivation   = $data['context_motivation'] ?? null;
    }

    public function getId(): ?int               { return $this->id; }
    public function getDemandId(): ?int         { return $this->demandId; }
    public function getProductName(): ?string   { return $this->productName; }
    public function getCategory(): ?string      { return $this->category; }
    public function getProductDescription(): ?string { return $this->productDescription; }
    public function getExpectedVolume(): ?string     { return $this->expectedVolume; }
    public function getEstimatedPriceGross(): ?float { return $this->estimatedPriceGross; }
    public function getContextMotivation(): ?string  { return $this->contextMotivation; }

    /**
     * Get category label (translated)
     */
    public function getCategoryLabel(): string
    {
        return match ($this->category) {
            'food'      => 'Alimentaire',
            'beverage'  => 'Boisson',
            'packaging' => 'Emballage',
            'other'     => 'Autre',
            default     => $this->category ?? '—',
        };
    }

    /**
     * Get formatted price
     */
    public function getFormattedPrice(): string
    {
        if ($this->estimatedPriceGross === null) {
            return '—';
        }
        return number_format($this->estimatedPriceGross, 2, ',', ' ') . ' €';
    }
}

