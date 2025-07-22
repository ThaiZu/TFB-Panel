<?php
namespace App\User\Models;

/**
 * Model dla użytkowników systemu franczyzowego
 */
class ClientOrderRejectionReasonModel {
    private $id;
    private $id_brand;
    private $content;


    public function __construct($data) {
        $this->id = $data['id'] ?? null;
        $this->id_brand = $data['id_brand'] ?? null;
        $this->content = $data['content'] ?? null;
    }

    public function getId() {
        return $this->id;
    }

    public function getIdBrand() {
        return $this->id_brand;
    }

    public function getContent() {
        return $this->content;
    }

}