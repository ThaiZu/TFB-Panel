<?php
namespace App\User\Models;

/**
 * Model dla produktów
 */
class ShopMaterialSupplierDeliveryTermsModel implements \JsonSerializable{
    private $lead_time_hours;
    private $delivery_days = [];

    /**
     * Konstruktor klasy
     *
     * @param array $data Tablica danych produktu
     */
    public function __construct(array $data) {
        $this->lead_time_hours = $data['lead_time_hours'] ?? null;

        if(isset($data['delivery_days'])) {
            foreach ($data['delivery_days'] as $day) {
                $this->delivery_days[] = new WeekDayModel($day);
            }
        }
    }

    public function jsonSerialize(): mixed {
        return [
            'lead_time_hours' => $this->lead_time_hours,
            'delivery_days' => $this->delivery_days
        ];
    }


    // Gettery

    public function getLeadTimeHours() {
        return $this->lead_time_hours;
    }

    public function getDeliveryDays() {
        return $this->delivery_days;
    }

    public function getDeliveryDayNumbers()
    {
        $day_numbers = [];
        foreach ($this->delivery_days as $day) {
            $day_numbers[] = $day->getDayNumber();
        }
        return $day_numbers;
    }
}
