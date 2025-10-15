<?php
namespace App\User\Models\KnowledgeBase;

use JsonSerializable;

class KnowledgeBaseCategoryModel implements JsonSerializable {
    private $id;
    private $name;
    public function __construct($data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public static function fromArray(array $data): self {
        return new self($data);
    }

    public function jsonSerialize(): array {
        return get_object_vars($this);
    }

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }
}