<?php


class LoggedUserModel{
    private $id;
    private $id_shop;
    private $panelSessionId;
    private $display_name;
    private $role;
    private $lang_code;
    private $permissions;

    public function __construct($data)
    {
        $this->id = $data['id_owner'];
        $this->panelSessionId = (int)($data['panel_session_id'] ?? 0);
        $this->id_shop = $data['owner_id_shop'];
        $this->display_name = $data['owner_name'];
        $this->role = $data['owner_role'];
        $this->lang_code = $data['owner_lang_code'];

//        if(isset($data['permissions']) && !empty($data['permissions'])){
//            foreach ($data['permissions'] as $item) {
//                $object = new ProductCompetenceModel($item);
//                $this->required_competences[] = $object;
//            }
//        }
        $this->permissions = $data['permissions'];
    }

    public function getId() {
        return $this->id;
    }

    public function getPanelSessionId(): int { return $this->panelSessionId; }

    public function getIdShop() {
        return $this->id_shop;
    }

    public function getDisplayName() {
        return $this->display_name;
    }

    public function getRole() {
        return $this->role;
    }

    public function getLanguageCode() {
        return $this->lang_code;
    }

    public function getPermissions() {
        return $this->permissions;
    }

}