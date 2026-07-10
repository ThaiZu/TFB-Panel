<?php
namespace App\User\Controllers\Pwa;

use App\User\Controllers\Controller;
use App\User\Services\Communication\NotificationService;

class NotificationsController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index(): void
    {
        $data['pwa_active_nav'] = 'notifications';
        $this->view('pwa/notifications/index', $data);
    }
}
