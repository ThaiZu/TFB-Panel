<?php
namespace App\User\Repositories\Communication;

use App\User\Core\ApiClient;
use App\User\Core\Models\Communication\NotificationModel;

class NotificationRepository
{
    public function __construct(
        private ApiClient $apiClient) {
    }

    public function getByShop($idShop, $statuses = ["published"])
    {
        $queryStr = "status=" . implode(',', $statuses);

        $response = $this->apiClient->get("/shops/{$idShop}/notifications?$queryStr");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new NotificationModel($object);
            }
        }
        return $objects;
    }

    public function markAsRead($id, $data)
    {
        return $this->apiClient->post("/notifications/{$id}/read", $data);
    }
    public function getReadByShop($idShop, $limit = 50, $offset = 0)
    {
        $response = $this->apiClient->get("/shops/{$idShop}/notifications/read?limit={$limit}&offset={$offset}");
        $objects = [];
        if (isset($response['data'])) {
            foreach ($response['data'] as $object) {
                $objects[] = new NotificationModel($object);
            }
        }
        return $objects;
    }

}