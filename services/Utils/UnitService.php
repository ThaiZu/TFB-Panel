<?php
namespace App\User\Services;



use App\User\Repositories\UnitRepository;

class UnitService {
    private $unitRepository;

    public function __construct(UnitRepository $unitRepository) {
        $this->unitRepository = $unitRepository;
    }

    public function getAll() {
        return $this->unitRepository->getAll();
    }


}