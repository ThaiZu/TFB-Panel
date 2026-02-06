<?php
namespace App\User\Models\Benchmark;

/**
 * Model dla produktów w zamówieniach klientów
 */
class CompetitorModel implements \JsonSerializable {
    private $id;
    private $shop_id;
    private $name;
    private $type;
    private $distance_km;
    private $city;
    private $notes;
    private $is_active;
    private $created_at;
    private $updated_at;

    private $observations = [];


    private ?int $observations_count = null;
    private ?string $last_observed_at = null; // 'YYYY-MM-DD'
    private ?int $days_since_last_observation = null;


    public function __construct(array $data)
    {
        $this->id = $data['id'] ?? null;
        $this->shop_id = $data['shop_id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->distance_km = $data['distance_km'] ?? null;
        $this->city = $data['city'] ?? null;
        $this->notes = $data['notes'] ?? null;
        $this->is_active = $data['is_active'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;

        if(isset($data['observations'])){
            foreach ($data['observations'] as $observation) {
                $this->observations[] = new CompetitorObservationModel($observation);
            }
        }
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'name' => $this->name,
            'type' => $this->type,
            'distance_km' => $this->distance_km,
            'city' => $this->city,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'observations' => $this->observations,
        ];
    }

    public function getId() { return $this->id; }
    public function getShopId() { return $this->shop_id; }
    public function getName() { return $this->name; }
    public function getType() { return $this->type; }
    public function getDistanceKm() { return $this->distance_km; }
    public function getCity() { return $this->city; }
    public function getNotes() { return $this->notes; }
    public function isActive() { return $this->is_active; }
    public function getCreatedAt() { return $this->created_at; }
    public function getUpdatedAt() { return $this->updated_at; }
    public function getObservations() { return $this->observations; }

    public function setObservationsCount(?int $v): void { $this->observations_count = $v; }
    public function getObservationsCount(): int { return (int)($this->observations_count ?? 0); }

    public function setLastObservedAt(?string $v): void { $this->last_observed_at = $v; }
    public function getLastObservedAt(): ?string { return $this->last_observed_at; }

    public function setDaysSinceLastObservation(?int $v): void { $this->days_since_last_observation = $v; }
    public function getDaysSinceLastObservation(): ?int { return $this->days_since_last_observation; }
}
