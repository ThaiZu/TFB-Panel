<?php
namespace App\User\Controllers\Shop;

use App\User\Controllers\Controller;
use App\User\Services\ShopDashboard\ShopDashboardScreen;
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
        $data['peppol_csrf'] = FranchiseCsrf::token();
        $data['shop'] = $this->shopService->getCurrent(['peppol_identifiers', 'employees']);

        $this->view("shop/current_information", $data);
    }

    public function salesSettings(): void
    {
        if ($screen = ShopDashboardScreen::data('settings', 'pdb_settings', 'vente')) { $this->view('shop-dashboard/index', $screen); return; }
        $this->view('shop/sales_settings', ['sales_settings_csrf' => FranchiseCsrf::token()]);
    }

    public function ajaxGetPeppolParticipants()
    {
        return $this->json($this->peppolService->getParticipants());
    }

    public function ajaxGeneratePeppolParticipants()
    {
        if (!FranchiseCsrf::validate($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            return $this->json(['success'=>false], 403);
        }
        $shop = (int)\GlobalRegistry::get('user')->getIdShop();
        if ($shop <= 0 || ($_SERVER['HTTP_X_SHOP_ID'] ?? '') !== (string)$shop) {
            return $this->json(['success'=>false], 409);
        }
        $response = $this->peppolService->generatePeppolParticipants();
        return $this->json($response, $response['code'] ?: 503);
    }

}
