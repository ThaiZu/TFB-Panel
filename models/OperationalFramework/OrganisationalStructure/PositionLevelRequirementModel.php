<?php

namespace App\User\Models\OperationalFramework\OrganisationalStructure;


class PositionLevelRequirementModel implements \JsonSerializable
{

    private $id;
    private $id_stage;
    private $type;
    private $name;
    private $description;


    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->id_stage = $data['id_stage'] ?? null;
        $this->type = $data['type'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_stage' => $this->id_stage,
            'type' => $this->type,
            'name' => $this->name,
            'description' => $this->description,
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getIdStage()
    {
        return $this->id_stage;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getName()
    {
        return $this->name;
    }
    public function getDescription()
    {
        return $this->description;
    }


}