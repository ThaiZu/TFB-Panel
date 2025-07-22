<?php

namespace App\User\Core;

use App\User\Repositories\MaterialStocktakingRepository;

class MaterialStocktakingService
{
    private $materialStocktakingRepository;

    public function __construct(MaterialStocktakingRepository $materialStocktakingRepository) {
        $this->materialStocktakingRepository = $materialStocktakingRepository;
    }

    public function verifyCodes($data)
    {
        return $this->materialStocktakingRepository->verifyCodes(\GlobalRegistry::get("user")->getIdShop(), $data);
    }

    public function acceptStocktaking($data, $type)
    {
        $data['elements'] = $data;
        $data['id_employee'] = \GlobalRegistry::get("user")->getId();
        $data['type'] = $type;

        return $this->materialStocktakingRepository->acceptStocktaking(\GlobalRegistry::get("user")->getIdShop(), $data);
    }

    public function getPDFData($id)
    {
        return $this->materialStocktakingRepository->getPDFData($id);
    }

    public function getAll()
    {
        return $this->materialStocktakingRepository->getAll(\GlobalRegistry::get("user")->getIdShop());
    }
}