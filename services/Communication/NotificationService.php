<?php
namespace App\User\Services\Communication;


use App\User\Repositories\Communication\NotificationRepository;

class NotificationService
{
    public function __construct(
        private NotificationRepository $notificationRepository
    )
    {
    }

    //crud
    public function getByShop($statuses = ['published'])
    {
        return $this->notificationRepository->getByShop(\GlobalRegistry::get('user')->getIdShop(), $statuses);
    }

    public function markAsRead($id)
    {
        $data = [
            "id_employee" => \GlobalRegistry::get('user')->getId(),
            "id_shop" => \GlobalRegistry::get('user')->getIdShop(),
            "id_notification" => $id,
            "date_read" => date('Y-m-d H:i:s')
        ];
        return $this->notificationRepository->markAsRead($id, $data);
    }
}