<?php
namespace App\User\Models\OperationalFramework\Structure;

/**
 * Model dla użytkowników systemu franczyzowego
 */
class WorkstationModel implements \JsonSerializable{
    private $id;
    private $name;
    private $description;

    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
    }

    public function jsonSerialize(): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description
        ];
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getDescription() {
        return $this->description;
    }

    public static function fromArray(array $data) : self
    {
        return new self([
            'id' => $data['id'] ?? null,
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null
        ]);
    }
}