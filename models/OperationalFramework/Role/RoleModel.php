<?php

namespace App\User\Models\OperationalFramework\Role;

use JsonSerializable;

class RoleModel implements JsonSerializable{
    private $id;
    private $name;
    private $permissions = [];

    public function __construct($data)
    {
        $this->id = $data['id']  ?? null;
        $this->name = $data['name']  ?? null;

        if(isset($data['permissions']) && !empty($data['permissions'])){
            foreach ($data['permissions'] as $item) {
                $object = null;
                $this->permissions[] = $object;
            }
        }
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'permissions' => $this->permissions
        ];
    }


    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getPermissions() {
        return $this->permissions;
    }

    public function getOnlyIdPermissions() {
        $resp = [];

        if(!empty($this->permissions)){
            foreach ($this->getPermissions() as $permission){
                $resp[] = $permission->getId();
            }
        }

        return $resp;
    }


}