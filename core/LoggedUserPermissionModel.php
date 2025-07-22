<?php

namespace App\Core;

class LoggedUserPermissionModel{

    private $name;

    public function __construct($name)
    {
        $this->name = $name ?? null;
    }

    public function getName()
    {
        return $this->name;
    }

}