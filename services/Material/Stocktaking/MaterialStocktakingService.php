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

    public function editStocktaking($idStocktaking, $data, $type)
    {
        $data['elements'] = $data['items'];
        $data['id_employee'] = \GlobalRegistry::get("user")->getId();
        $data['type'] = $type;

        return $this->materialStocktakingRepository->editStocktaking($idStocktaking, $data);
    }

    public function getPDFData($id)
    {
        return $this->materialStocktakingRepository->getPDFData($id);
    }

    public function getAll()
    {
        return $this->materialStocktakingRepository->getAll(\GlobalRegistry::get("user")->getIdShop());
    }

    public function revertLastStocktaking()
    {
        return $this->materialStocktakingRepository->revertLastStocktaking(\GlobalRegistry::get("user")->getIdShop());
    }

    public function getById($id)
    {
        return $this->materialStocktakingRepository->getById($id);
    }
}