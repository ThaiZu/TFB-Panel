<?php
namespace App\User\Repositories\Consultant;

use App\User\Core\ApiClient;
use App\User\Models\Consultant\ConsultantModel;

/**
 * Repozytorium po stronie panel pobierające zespół konsultantów
 * oraz ich obszary odpowiedzialności z opisami.
 *
 * Używane przez moduł Cases (widok startowy) w pierwszej iteracji.
 */
class ConsultantRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {}

    /**
     * Zwraca aktywnych konsultantów z obszarami odpowiedzialności.
     *
     * @return ConsultantModel[]
     */
    public function getActiveTeam(): array
    {
        $response = $this->apiClient->get('/panel/consultants');
        $items    = $response['data'] ?? [];

        $consultants = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            // Dociągnij obszary odpowiedzialności per membership
            $membershipId = (int)($item['membership_id'] ?? 0);
            $areas        = $membershipId > 0 ? $this->fetchAreas($membershipId) : [];

            $item['areas']  = $areas;
            $consultants[]  = new ConsultantModel($item);
        }

        return $consultants;
    }

    /**
     * Pobiera obszary odpowiedzialności dla danego membership.
     * Korzysta z istniejącego publicznego endpointu /consultant-memberships/{id}/area-descriptions.
     *
     * @return array<array{key: string, label: string, description: ?string, duties: array<string>}>
     */
    private function fetchAreas(int $membershipId): array
    {
        try {
            $response = $this->apiClient->get("/consultant-memberships/{$membershipId}/area-descriptions");
            return $response['data'] ?? [];
        } catch (\Throwable) {
            return [];
        }
    }
}

