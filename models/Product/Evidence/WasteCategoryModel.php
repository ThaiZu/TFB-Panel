<?php
namespace App\User\Models\Product\Evidence;

class WasteCategoryModel implements \JsonSerializable
{
    private $id;
    private $name;
    private $waste_qty;
    private $ca_waste_net;
    private $recipe_waste_gross;
    private $pct_ca_over_recipe;
    private $products = [];

    public function __construct($data)
    {
        $this->id = $data['id'] ?? $data['id_category'] ?? $data['category_id'] ?? '';
        $this->name = $data['name'] ?? $data['category_name'] ?? '';
        $this->waste_qty = $data['waste_qty'] ?? 0;
        $this->ca_waste_net = $data['ca_waste_net'] ?? 0;
        $this->recipe_waste_gross = $data['recipe_waste_gross'] ?? 0;
        $this->pct_ca_over_recipe = $data['pct_ca_over_recipe'] ?? 0;
        $this->products = $data['products'] ?? [];
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'waste_qty' => $this->waste_qty,
            'ca_waste_net' => $this->ca_waste_net,
            'recipe_waste_gross' => $this->recipe_waste_gross,
            'pct_ca_over_recipe' => $this->pct_ca_over_recipe,
            'products' => $this->products,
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
        return $this->pct_ca_over_recipe;
    }
    public function getProducts()
    {
        return $this->products;
    }

    public static function fromArray(array $data): self
    {
        $products = [];
        if (isset($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $productData) {
                $products[] = WasteProductModel::fromArray($productData);
            }
            $data['products'] = $products;
        }
        return new self($data);
    }

}