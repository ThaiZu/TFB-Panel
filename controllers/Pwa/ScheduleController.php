<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\ScheduleService;
use App\User\Services\ShopService;

class ScheduleController extends Controller
{
    public function __construct(
        private ScheduleService $scheduleService,
        private ShopService $shopService
    ) {}

    public function index(): void
    {
        $data['shop']           = $this->safeFetch([$this->shopService, 'getCurrent'], $this->errors, [], null);
        $data['pwa_active_nav'] = 'schedule';

        $this->view('pwa/schedule/index', $data);
    }
}
