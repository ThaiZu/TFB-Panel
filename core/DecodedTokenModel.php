<?php

namespace App\Core;

class DecodedTokenModel{

    private $id_owner;
    private $owner_name;
    private $owner_id_shop;
    private $owner_role;
    private $owner_lang;
    private $owner_head_role;
    private $owner_permissions = [];
    private $expiry_date;

    public function __construct($data)
    {
        $this->id_owner = $data['id_owner'] ?? null;
        $this->owner_name = $data['owner_name'] ?? null;
        $this->owner_id_shop = $data['owner_id_shop'] ?? null;
        $this->owner_role = $data['owner_role'] ?? null;
        $this->owner_lang = $data['owner_lang'] ?? null;
        $this->owner_head_role = $data['owner_head_role'] ?? null;
        $this->expiry_date = $data['expiry_date'] ?? null;

        if (isset($data["permissions"]) && is_array($data["permissions"])) {
            foreach ($data["permissions"] as $group => $permissions) {
                $this->owner_permissions[$group] = $permissions;
            }
        }

    }

    public function getIdOwner()
    {
        return $this->id_owner;
    }

    public function getOwnerName()
    {
        return $this->owner_name;
    }

    public function getOwnerIdShop()
    {
        return $this->owner_id_shop;
    }

    public function getOwnerRole()
    {
        return $this->owner_role;
    }

    public function getOwnerLang()
    {
        return $this->owner_lang;
    }

    public function getOwnerHearRole()
    {
        return $this->owner_head_role;
    }

    public function getOwnerPermissions()
    {
        return $this->owner_permissions;
    }

    public function getExpiryDate()
    {
        return $this->expiry_date;
    }

}