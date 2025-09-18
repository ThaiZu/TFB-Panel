<?php
namespace App\User\Services\Marketing;

use DateTime;
use App\User\Exceptions\DataNotFoundException;
use App\User\Repositories\Marketing\MarketingMaterialRepository;

class MarketingMaterialService
{
    private MarketingMaterialRepository $marketingMaterialRepository;

    public function __construct(
        MarketingMaterialRepository $marketingMaterialRepository,
    )
    {
        $this->marketingMaterialRepository = $marketingMaterialRepository;
    }

    public function getForCurrentShop()
    {
        $elems = $this->marketingMaterialRepository->getByShop(\GlobalRegistry::get('user')->getIdShop());
        if (empty($elems)) {
            throw new DataNotFoundException(getMessageDirectTranslation("marketing", "no_available_marketing_materials"));
        }
        return $elems;
    }

    public function getById(int $id)
    {
        return $this->marketingMaterialRepository->getById($id);
    }

    public function getTypes()
    {
        $elems = $this->marketingMaterialRepository->getTypes();
        if (empty($elems)) {
            throw new DataNotFoundException(getMessageDirectTranslation("marketing", "no_available_marketing_types"));
        }
        return $elems;
    }




}
