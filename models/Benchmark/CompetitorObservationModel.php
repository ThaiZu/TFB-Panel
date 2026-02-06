<?php
namespace App\User\Models\Benchmark;

/**
 * Model dla produktów w zamówieniach klientów
 */
class CompetitorObservationModel implements \JsonSerializable {

    private $id;
    private $shop_id;
    private $competitor_id;
    private $observed_at;
    private $source;
    private $notes;
    private $created_at;
    private $updated_at;

    private $items = [];


    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->shop_id = $data['shop_id'] ?? null;
        $this->competitor_id = $data['competitor_id'] ?? null;
        $this->observed_at = $data['observed_at'] ?? null;
        $this->source = $data['source'] ?? null;
        $this->notes = $data['notes'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;

        if(isset($data['items']) && is_array($data['items'])) {
            $this->items = [];
            foreach ($data['items'] as $itemData) {
                $this->items[] = new CompetitorObservationItemModel($itemData);
            }
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'competitor_id' => $this->competitor_id,
            'observed_at' => $this->observed_at,
            'source' => $this->source,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'items' => $this->items
        ];
    }

    public function getId() { return $this->id; }
    public function getShopId() { return $this->shop_id; }
    public function getCompetitorId() { return $this->competitor_id; }
    public function getObservedAt() { return $this->observed_at; }
    public function getSource() { return $this->source; }
    public function getNotes() { return $this->notes; }
    public function getItems() { return $this->items; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }

}
