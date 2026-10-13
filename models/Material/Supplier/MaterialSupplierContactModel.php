<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class MaterialSupplierContactModel implements \JsonSerializable{

    private $id;
    private $id_shop;
    private $id_supplier;
    private $phone;
    private $name;
    private $email;
    private $locale;
    private $note;

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->id = $data['id'] ?? null;
        $this->id_shop = $data['id_shop'] ?? null;
        $this->id_supplier = $data['id_supplier'] ?? null;
        $this->phone = $data['phone'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->locale = $data['locale'] ?? 'fr';
        $this->note = $data['note'] ?? null;
    }

    public function jsonSerialize(): mixed {
        return [
            'id' => $this->id,
            'id_shop' => $this->id_shop,
            'id_supplier' => $this->id_supplier,
            'phone' => $this->phone,
            'name' => $this->name,
            'email' => $this->email,
            'locale' => $this->locale,
            'note' => $this->note
        ];
    }


    // Gettery

    public function getId(): ?int {
        return $this->id;
    }

    public function getIdShop(): ?int {
        return $this->id_shop;
    }

    public function getIdSupplier(): ?int {
        return $this->id_supplier;
    }

    public function getPhone(): ?string {
        return $this->phone;
    }

    public function getName(): ?string {
        return $this->name;
    }

    public function getEmail(): ?string {
        return $this->email;
    }

    public function getLocale(): string {
        return $this->locale ?: 'fr';
    }

    public function getNote(): ?string {
        return $this->note;
    }


    public static function fromArray(array $data) : self
    {
        return new self([
            'id' => $data['id'] ?? null,
            'id_shop' => $data['id_shop'] ?? null,
            'id_supplier' => $data['id_supplier'] ?? null,
            'phone' => $data['phone'] ?? null,
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'locale' => $data['locale'] ?? 'fr',
            'note' => $data['note'] ?? null
        ]);
    }
}
