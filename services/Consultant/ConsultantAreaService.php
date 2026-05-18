<?php
namespace App\User\Services\Consultant;

use App\User\Models\Consultant\ConsultantAreaModel;
use App\User\Repositories\Consultant\ConsultantAreaRepository;

/**
 * Serwis po stronie panel obsługujący obszary odpowiedzialności konsultanta.
 *
 * W bieżącej iteracji:
 *   — getAvailableAreas()       → słownik dla selecta "temat kontaktu"
 *   — getAreasForPosition()     → obszary przypisane do konkretnego stanowiska
 *
 * W kolejnych iteracjach serwis zostanie rozszerzony o:
 *   — routowanie interakcji do właściwego konsultanta na podstawie wybranego obszaru
 *   — tworzenie CRM case powiązanego z obszarem
 */
class ConsultantAreaService
{
    public function __construct(
        private ConsultantAreaRepository $areaRepository
    ) {}

    /**
     * Zwraca pełny słownik obszarów z tłumaczeniami — do prezentacji jako opcje wyboru tematu interakcji.
     *
     * @param string $langCode Kod języka (np. 'pl', 'en') — przekazywany jako query param do API
     * @return ConsultantAreaModel[]
     */
    public function getAvailableAreas(string $langCode = 'en'): array
    {
        return $this->areaRepository->getAvailableAreas($langCode);
    }

    /**
     * Zwraca klucze obszarów przypisanych do stanowiska konsultanta.
     * Używane do weryfikacji, czy konsultant obsługuje dany temat.
     */
    public function getAreaKeysForPosition(int $positionId): array
    {
        return $this->areaRepository->getAreaKeysForPosition($positionId);
    }
}

