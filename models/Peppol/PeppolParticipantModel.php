<?php
namespace App\User\Models\Shop;

use JsonSerializable;

/**
 * Informacje o urządzeniu
 */
class PeppolParticipantModel implements JsonSerializable
{
    private $id;
    private $idShop;
    private $identifier;
    private $is_active;
    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->idShop = $data['idShop'] ?? null;
        $this->identifier = $data['identifier'] ?? null;
        $this->is_active = $data['is_active'] ?? null;
    }

    public function getId()
    {
        return $this->id;
    }
    public function getIdShop()
    {
        return $this->idShop;
    }
    public function getIdentifier()
    {
        return $this->identifier;
    }
    public function isActive()
    {
        return $this->is_active;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'idShop' => $this->idShop,
            'identifier' => $this->identifier,
            'is_active' => $this->is_active,
        ];
    }

    public static function fromArray(array $data): PeppolParticipantModel
    {
        return new PeppolParticipantModel($data);
    }
}