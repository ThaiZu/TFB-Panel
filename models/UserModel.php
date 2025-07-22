<?php
namespace App\User\Models;

/**
 * Użytkownik logujący się do panelu zarządzania sklepem franczyzowym
 */
class UserModel{
    private $id;
    private $id_shop;
    private $display_name;
    private $role;
    private $language;
    private $head_role;
    private $permissions;


    public function __construct($data)
    {
        $this->id = $data['id'];
        $this->id_shop = $data['id_shop'];
        $this->display_name = $data['display_name'];
        $this->role = $data['role'];
        $this->language = $data['language'];
        $this->head_role = $data['head_role'];
        $this->permissions = $data['permissions'];
    }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getId() {
        return $this->id;
    }

    public function getDisplayName() {
        return $this->display_name;
    }

    public function getRole() {
        return $this->role;
    }

    public function getLanguage() {
        return $this->language;
    }

    public function getHeadRole() {
        return $this->head_role;
    }

    public function getPermissions() {
        return $this->permissions;
    }

}