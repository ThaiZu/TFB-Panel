<?php
namespace App\User\Models\Product\Evidence;

class WasteProductModel implements \JsonSerializable
{

    private $id;
    private $name;
    private $waste_qty;
    private $ca_waste_net;
    private $recipe_waste_gross;
    private $pct_window_ca_over_recipe;
    private $pct_waste_to_sold;
    private $sold_qty;
    private $top_reason;
    private $top_reason_count;

    public function __construct($data)
    {
        $this->id = $data['id'] ?? $data['id_product'] ?? null;
        $this->name = $data['name'] ?? $data['product_name'] ?? '';
        $this->waste_qty = $data['waste_qty'] ?? 0;
        $this->ca_waste_net = $data['ca_waste_net'] ?? 0;
        $this->recipe_waste_gross = $data['recipe_waste_gross'] ?? 0;
        $this->pct_window_ca_over_recipe = $data['pct_window_ca_over_recipe'] ?? 0;
        $this->pct_waste_to_sold = $data['pct_waste_to_sold'] ?? 0;
        $this->sold_qty = $data['sold_qty'] ?? 0;
        $this->top_reason = $data['top_reason'] ?? 0;
        $this->top_reason_count = $data['top_reason_count'] ?? 0;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'waste_qty' => $this->waste_qty,
            'ca_waste_net' => $this->ca_waste_net,
            'recipe_waste_gross' => $this->recipe_waste_gross,
            'pct_window_ca_over_recipe' => $this->pct_window_ca_over_recipe,
            'pct_waste_to_sold' => $this->pct_waste_to_sold,
            'sold_qty' => $this->sold_qty,
            'top_reason' => $this->top_reason,
            'top_reason_count' => $this->top_reason_count,
        ];
    }

    public function getId()
    {
        return $this->id;
    }
    public function getName()
    {
        return $this->name;
    }
    public function getWasteQty()
    {
        return $this->waste_qty;
    }
    public function getCaWasteNet()
    {
        return $this->ca_waste_net;
    }
    public function getRecipeWasteGross()
    {
        return $this->recipe_waste_gross;
    }
    public function getPctCaOverRecipe()
    {
        return $this->pct_window_ca_over_recipe;
    }
    public function getPctWasteToSold()
    {
        return $this->pct_waste_to_sold;
    }
    public function getSoldQuantity()
    {
        return $this->sold_qty;
    }
    public function getTopReason()
    {
        return $this->top_reason;
    }
    public function getTopReasonCount()
    {
        return $this->top_reason_count;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

}