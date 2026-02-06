<?php
namespace App\User\Services\Benchmark;


use App\User\Repositories\Benchmark\ObservationRepository;

class ObservationService
{

    public function __construct(
        private ObservationRepository $observationRepository
    )
    { }


    public function insert($competitorId, $data)
    {
        return $this->observationRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $competitorId, $data);
    }

    public function getLast($id)
    {
        return $this->observationRepository->getLast(\GlobalRegistry::get('user')->getIdShop(), $id);
    }


    public function delete($observationId)
    {
        return $this->observationRepository->delete(\GlobalRegistry::get('user')->getIdShop(), $observationId);
    }

    public function getById($observationId, $include = [])
    {
        return $this->observationRepository->getById(\GlobalRegistry::get('user')->getIdShop(), $observationId, $include);
    }

    public function getByCompetitorId($competitorId, $include = [])
    {
        return $this->observationRepository->getByCompetitorId(\GlobalRegistry::get('user')->getIdShop(), $competitorId, $include);
    }
}
