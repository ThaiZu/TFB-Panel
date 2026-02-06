<?php

namespace App\User\Models\OperationalFramework\Role;

use JsonSerializable;

class AdminRoleModel implements JsonSerializable{
    private $id;
    private $name;

    public function __construct($data)
    {
        $this->id = $data['id']  ?? null;
        $this->name = $data['name']  ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'name' => $this->name
        ];
    }


    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

}