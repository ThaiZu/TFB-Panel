<?php

namespace App\Core;

class DecodedRefreshTokenModel{

    private $id_owner;
    private $expiry_date;


    public function __construct($data)
    {
        $this->id_owner = $data['id_owner'] ?? null;
        $this->expiry_date = $data['expiry_date'] ?? null;
    }

    public function getIdOwner()
    {
        return $this->id_owner;
    }

    public function getExpiryDate()
    {
        return $this->expiry_date;
    }

}