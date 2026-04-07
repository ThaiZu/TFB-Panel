<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\ShopService;

class ShopController extends Controller
{
    public function __construct(
        private ShopService $shopService
    ) {}

    public function index(): void
    {
        $data['shop']           = $this->safeFetch(
            [$this->shopService, 'getCurrent'],
            $this->errors,
            [['employees']],
            null
        );
        $data['pwa_active_nav'] = 'shop';

        $this->view('pwa/shop/index', $data);
    }
}
