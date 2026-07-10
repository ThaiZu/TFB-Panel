<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\ShopService;
use GlobalRegistry;

class InsightController extends Controller
{
    public function __construct(
        private ShopService $shopService
    ) {}

    public function index(): void
    {
        $user   = GlobalRegistry::get('user');
        $shopId = (int)($user?->getIdShop() ?? 0);

        $data['current_year']   = (int) date('Y');
        $data['current_month']  = (int) date('n');
        $data['shop_id']        = $shopId;
        $data['shop']           = $this->safeFetch([$this->shopService, 'getCurrent'], $this->errors, [], null);
        $data['pwa_active_nav'] = 'insight';

        $this->view('pwa/insight/index', $data);
    }
}