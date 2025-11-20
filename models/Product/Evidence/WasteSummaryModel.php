<?php
namespace App\User\Models\Product\Evidence;

class WasteSummaryModel implements \JsonSerializable
{

    private $net_turnover;
    private $total_waste_qty;
    private $total_ca_waste_net;
    private $total_recipe_waste_gross;
    private $pct_window_ca_over_recipe;
    private $wasted_products_sold_quantity;
    private $total_sold_products_qty;
    private $waste_to_sold_ratio;


    public function __construct($data)
    {
        $this->net_turnover = $data['net_turnover'] ?? 0;
        $this->total_waste_qty = $data['total_waste_qty'] ?? 0;
        $this->total_ca_waste_net = $data['total_ca_waste_net'] ?? 0;
        $this->total_recipe_waste_gross = $data['total_recipe_waste_gross'] ?? 0;
        $this->pct_window_ca_over_recipe = $data['pct_window_ca_over_recipe'] ?? 0;
        $this->wasted_products_sold_quantity = $data['wasted_products_sold_quantity'] ?? 0;
        $this->total_sold_products_qty = $data['total_sold_products_qty'] ?? 0;
        $this->waste_to_sold_ratio = $data['waste_to_sold_ratio'] ?? 0;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'net_turnover' => $this->net_turnover,
            'total_waste_qty' => $this->total_waste_qty,
            'total_ca_waste_net' => $this->total_ca_waste_net,
            'total_recipe_waste_gross' => $this->total_recipe_waste_gross,
            'pct_window_ca_over_recipe' => $this->pct_window_ca_over_recipe,
            'wasted_products_sold_quantity' => $this->wasted_products_sold_quantity,
            'total_sold_products_qty' => $this->total_sold_products_qty,
            'waste_to_sold_ratio' => $this->waste_to_sold_ratio,
        ];
    }

    public function getNetTunrover()
    {
        return $this->net_turnover;
    }
    public function getTotalWasteQuantity()
    {
        return $this->total_waste_qty;
    }
    public function getTotalCaWasteNet()
    {
        return $this->total_ca_waste_net;
    }
    public function getTotalRecipeWasteGross()
    {
        return $this->total_recipe_waste_gross;
    }
    public function getPctWindowCaOverRecipe()
    {
        return $this->pct_window_ca_over_recipe;
    }
    public function getWastedProductsSoldQuantity()
    {
        return $this->wasted_products_sold_quantity;
    }
    public function getTotalSoldProductsQuantity()
    {
        return $this->total_sold_products_qty;
    }
    public function getWasteToSoldRatio()
    {
        return $this->waste_to_sold_ratio;
    }

}