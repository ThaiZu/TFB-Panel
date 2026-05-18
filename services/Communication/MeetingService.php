<?php
namespace App\User\Services\Communication;

use App\User\Repositories\Communication\MeetingRepository;

class MeetingService
{
    public function __construct(
        private MeetingRepository $meetingRepository
    ) {}

    public function getMeetingsForCurrentShop(): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->meetingRepository->getForShop($idShop);
    }

    public function getUpcomingForCurrentShop(): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->meetingRepository->getUpcomingForShop($idShop);
    }

    public function getPastForCurrentShop(): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->meetingRepository->getPastForShop($idShop);
    }
}

