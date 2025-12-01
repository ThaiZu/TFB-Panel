<?php
namespace App\User\Services\Peppol;

use App\User\Repositories\Peppol\PeppolRepository;

class PeppolService
{

    public function __construct(
        private PeppolRepository $peppolRepository
    )
    {}

    public function getParticipants()
    {
        return $this->peppolRepository->getParticipantsByIdShop(\GlobalRegistry::get('user')->getIdShop());
    }

    public function generatePeppolParticipants()
    {
        return $this->peppolRepository->generatePeppolParticipants(\GlobalRegistry::get('user')->getIdShop());
    }
}