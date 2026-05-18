<?php
namespace App\User\Services\B2B;

use App\User\Repositories\B2B\B2BClientAttributesRepository;

/**
 * Serwis atrybutów opisowych klientów B2B po stronie panelu.
 */
class B2BClientAttributesService
{
    public function __construct(private B2BClientAttributesRepository $repository) {}

    public function getDictionaries(int $shopId): array
    {
        return $this->repository->getDictionaries($shopId);
    }

    public function getAttributes(int $shopId, int $clientId): array
    {
        return $this->repository->getAttributes($shopId, $clientId);
    }

    public function saveAttributes(int $shopId, int $clientId, array $data): array
    {
        return $this->repository->saveAttributes($shopId, $clientId, $data);
    }
}

