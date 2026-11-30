<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Core\FranchiseCsrf;
use App\User\Services\Peppol\PeppolService;
use App\User\Services\ShopService;

class ShopController extends Controller
{

    public function __construct(
        private ShopService $shopService,
        private PeppolService $peppolService
    )
    {}

    public function currentInformation()
    {
        $data['menu_availability_csrf'] = FranchiseCsrf::token();
        $data['shop'] = $this->shopService->getCurrent(['peppol_identifiers', 'employees']);

        $this->view("shop/current_information", $data);
    }

    public function ajaxGetPeppolParticipants()
    {
        return $this->json($this->peppolService->getParticipants());
    }

    public function ajaxGeneratePeppolParticipants()
    {
        $response = $this->peppolService->generatePeppolParticipants();
        return $this->json($response, $response['code']);
    }

}