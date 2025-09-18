<?php
namespace App\User\Models\Marketing;

class MarketingMaterialTypeModel implements \JsonSerializable {
    private $code;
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

    public function getCode() {
        return $this->code;
    }

    public function getName() {
        return $this->name;
    }
}