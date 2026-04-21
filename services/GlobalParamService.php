<?php
namespace App\User\Services;

use App\User\Repositories\GlobalParamRepository;

class GlobalParamService
{
    public function __construct(
        private GlobalParamRepository $repository
    ) {}

    /**
     * Zwraca wartość parametru jako float.
     * Domyślnie 0.0 gdy parametr nie istnieje.
     */
    public function getFloat(string $key, float $default = 0.0): float
    {
        $param = $this->repository->getParam($key);
        return $param ? (float)$param['value'] : $default;
    }
}

