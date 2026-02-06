<?php
namespace App\User\Services\Benchmark;

use App\User\Repositories\Benchmark\CompetitorRepository;
use App\User\Repositories\Benchmark\ObservationItemRepository;

class ObservationItemService
{

    public function __construct(
        private ObservationItemRepository $observationItemRepository
    )
    { }

    public function insert($competitorId, $observationId, $data)
    {
        return $this->observationItemRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $competitorId, $observationId, $data);
    }

    public function update($observationId, $itemId, $data)
    {
        return $this->observationItemRepository->patch(\GlobalRegistry::get('user')->getIdShop(), $observationId, $itemId, $data);
    }

    public function delete($observationId, $itemId)
    {
        return $this->observationItemRepository->delete(\GlobalRegistry::get('user')->getIdShop(), $observationId, $itemId);
    }
}
