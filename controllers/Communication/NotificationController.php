<?php
namespace App\User\Controllers\Communication;

use App\User\Controllers\Controller;
use App\User\Services\Communication\NotificationService;

class NotificationController extends Controller
{

    public function __construct(
        private NotificationService $notificationService
    )
    {
    }

    public function ajaxGetNotifications()
    {
        $statuses = ["published"];

        if(isset($_GET['status'])){
            $splitted = explode(',', $_GET['status']);
            $statuses = array_map('trim', $splitted);
        }

        $resp = $this->notificationService->getByShop($statuses);
        return $this->json($resp);
    }

    public function ajaxMarkNotificationAsRead($id)
    {
        $resp = $this->notificationService->markAsRead($id);
        return $this->json($resp);
    }

    public function history()
    {
        $limit  = isset($_GET['limit'])  ? (int)$_GET['limit']  : 50;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $data['notifications'] = $this->notificationService->getReadByShop($limit, $offset);

        $data['limit']  = $limit;
        $data['offset'] = $offset;
        $this->view("communication/notification_history", $data);
    }
    public function ajaxGetReadNotifications()
    {
        $limit  = isset($_GET['limit'])  ? (int)$_GET['limit']  : 50;
        $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
        $resp = $this->notificationService->getReadByShop($limit, $offset);
        return $this->json($resp);
    }

}
