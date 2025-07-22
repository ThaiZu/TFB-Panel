<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class UnitModel implements \JsonSerializable{
    private $id;
    private $name;
    private $conversion_factor;

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->conversion_factor = $data['conversion_factor'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'conversion_factor' => $this->conversion_factor
        ];
    }


    // Gettery

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

    public function getConversionFactor() {
        if(is_null($this->conversion_factor))
            return 1;

        return $this->conversion_factor;
    }

}
