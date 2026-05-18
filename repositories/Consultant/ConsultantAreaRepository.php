<?php
namespace App\User\Repositories\Consultant;

use App\User\Core\ApiClient;
use App\User\Models\Consultant\ConsultantAreaModel;

/**
 * Repozytorium po stronie panel — pobieranie słownika obszarów konsultanta
 * i obszarów przypisanych do stanowiska.
 *
 * Fundament pod mechanizm CRM cases (kolejne iteracje).
 */
class ConsultantAreaRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {}

    /**
     * Zwraca pełny słownik dostępnych obszarów jako listę modeli.
     * Przekazuje lang_code do API, aby otrzymać tłumaczenia etykiet.
     *
     * @return ConsultantAreaModel[]
     */
    public function getAvailableAreas(string $langCode = 'en'): array
    {
        $response = $this->apiClient->get('/consultant/responsibility-areas?lang_code=' . urlencode($langCode));
        $areas = [];

        foreach ($response['data'] ?? [] as $item) {
            $areas[] = new ConsultantAreaModel($item['key'], $item['label']);
        }

        return $areas;
    }

    /**
     * Zwraca klucze obszarów przypisanych do konkretnego stanowiska konsultanta.
     */
    public function getAreaKeysForPosition(int $positionId): array
    {
        $response = $this->apiClient->get("/positions/{$positionId}/consultant-areas");
        return $response['data'] ?? [];
    }
}

