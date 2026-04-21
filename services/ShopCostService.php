<?php
namespace App\User\Services;


use App\User\Repositories\ShopCostRepository;
use GlobalRegistry;

class ShopCostService {
    private $shopCostRepository;


    public function __construct(ShopCostRepository $shopCostRepository) {
        $this->shopCostRepository = $shopCostRepository;
    }

    public function getCostsForMonthYear($month_year)
    {
        $id_shop = GlobalRegistry::get('user')->getIdShop();
        $resp = $this->shopCostRepository->getCostsForMonthYear($id_shop, $month_year);

        return $resp == null ? [] : $resp;
    }

    public function insert($data)
    {
        return $this->shopCostRepository->insert(GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function update($id, $data)
    {
        return $this->shopCostRepository->update($id, $data);
    }

    public function delete($id)
    {
        return $this->shopCostRepository->delete($id);
    }

    public function copyFromPreviousMonth($targetPeriod)
    {
        $id_shop = GlobalRegistry::get('user')->getIdShop();
        return $this->shopCostRepository->copyFromPreviousMonth($id_shop, $targetPeriod);
    }
}