<?php

namespace App\User\Services;

use App\User\Repositories\DeviceRepository;

class DeviceService
{
    private $deviceRepository;

    /**
     * @param DeviceRepository $deviceRepository
     */
    public function __construct(
        DeviceRepository $deviceRepository
    )
    {
        $this->deviceRepository = $deviceRepository;
    }

    public function getByShop($id_shop)
    {
        return $this->deviceRepository->getDevicesByShop($id_shop);
    }




}