<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class WeekDayModel implements \JsonSerializable{
    private $id;
    private $name;

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'name' => $this->name
        ];
    }


    // Gettery

    public function getId() {
        return $this->id;
    }

    public function getDayNumber() {
        return $this->id;
    }

    public function getName() {
        return $this->name;
    }

}
