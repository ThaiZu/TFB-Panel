<?php
namespace App\User\Repositories\KnowledgeBase;

use App\User\Core\ApiClient;
use App\User\Models\KnowledgeBase\KnowledgeBaseResourceModel;

class KnowledgeBaseResourceRepository
{
    private $apiClient;

    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getByShop($idShop)
    {
        $response = $this->apiClient->get("/shops/$idShop/knowledge-base/resources");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new KnowledgeBaseResourceModel($object);
            }
        }

        return $objects;
    }
}