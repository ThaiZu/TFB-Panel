<?php
namespace App\User\Services\OperationalFramework\OrganisationalStructure;

use App\User\Repositories\OperationalFramework\OrganisationalStructure\PositionRepository;

class PositionService
{
    public function __construct(
        private PositionRepository $positionRepository
    ) {}

    public function getAll(array $include = []): array
    {
        return $this->positionRepository->getAll($include);
    }

    public function getByAppType(string $appType, array $include = []): array
    {
        return $this->positionRepository->getByAppType($appType, $include);
    }

    public function getById(int $id, array $include = [])
    {
        return $this->positionRepository->getById($id, $include);
    }

    public function assignToEmployee(int $employeeId, int $positionId, ?int $levelId): array
    {
        return $this->positionRepository->assignToEmployee($employeeId, $positionId, $levelId);
    }

    public function unassignFromEmployee(int $employeeId, int $positionId): array
    {
        return $this->positionRepository->unassignFromEmployee($employeeId, $positionId);
    }
}

