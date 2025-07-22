<?php
namespace App\User\Models;

/**
 * Model opakowania materiału
 */
class RecipeModel implements \JsonSerializable
{
    private $id;
    private $name;
    private $cost_net;
    private $cost_gross;

    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->cost_net = $data['cost_net'] ?? null;
        $this->cost_gross = $data['cost_gross'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'cost_net' => $this->cost_net,
            'cost_gross' => $this->cost_gross
        ];
    }

    // Gettery

    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getCostNet() { return $this->cost_net; }
    public function getCostGross() { return $this->cost_gross; }

}
