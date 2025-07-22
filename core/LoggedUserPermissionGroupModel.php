<?php

namespace App\Core;

class LoggedUserPermissionGroupModel{

    private $permissions = [];

    public function __construct($permissionsArray = []) {
        foreach ($permissionsArray as $permissionName) {
            $this->permissions[] = new LoggedUserPermissionModel($permissionName);
        }
    }

    public function getPermissions() {
        return $this->permissions;
    }

    public function listPermissionNames() {
        $permissionNames = [];
        foreach ($this->permissions as $permission) {
            $permissionNames[] = $permission->getName();
        }
        return $permissionNames;
    }

}