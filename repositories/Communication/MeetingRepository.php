<?php
namespace App\User\Repositories\Communication;

use App\User\Core\ApiClient;
use App\User\Models\Communication\MeetingModel;

class MeetingRepository
{
    public function __construct(
        private ApiClient $apiClient
    ) {}

    public function getForShop(int $idShop): array
    {
        $response = $this->apiClient->get("/panel/shops/{$idShop}/meetings");
        return $this->mapToModels($response);
    }

    public function getUpcomingForShop(int $idShop): array
    {
        $response = $this->apiClient->get("/panel/shops/{$idShop}/meetings/upcoming");
        return $this->mapToModels($response);
    }

    public function getPastForShop(int $idShop): array
    {
        $response = $this->apiClient->get("/panel/shops/{$idShop}/meetings/past");
        return $this->mapToModels($response);
    }

    private function mapToModels(array $response): array
    {
        $objects = [];
        // API zwraca {'data': [...meetings...]}, ApiClient zapisuje cały body do $response['data'],
        // więc rzeczywista lista spotkań jest pod $response['data']['data'].
        $items = $response['data']['data'] ?? [];
        foreach ($items as $item) {
            if (is_array($item)) {
                $objects[] = new MeetingModel($item);
            }
        }
        return $objects;
    }
}

