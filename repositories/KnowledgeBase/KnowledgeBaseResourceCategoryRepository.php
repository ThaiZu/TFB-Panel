<?php
namespace App\User\Repositories\KnowledgeBase;

use App\User\Core\ApiClient;
use App\User\Models\KnowledgeBase\KnowledgeBaseCategoryModel;

class KnowledgeBaseResourceCategoryRepository
{
    public function __construct(
        private ApiClient $apiClient) {
    }

    //crud for /knowledge-base/categories   endpoint
    public function getAll()
    {
        $response = $this->apiClient->get("/knowledge-base/categories");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new KnowledgeBaseCategoryModel($object);
            }
        }

        return $objects;
    }
}