<?php
namespace App\User\Services\OperationalFramework\Structure;


use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\Structure\CategoryModel;

class CategoryRepository
{
    public function __construct(
        private ApiClient $apiClient
    )
    {
    }

    public function getAll($include = [])
    {
        $queryStr = "";
        if(!empty($include)) {
            $includeStr = implode(',', $include);
            $queryStr .= "?include=" . urlencode($includeStr);
        }

        $response = $this->apiClient->get("/operational-framework/structure/categories{$queryStr}");

        $objects = [];
        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new CategoryModel($object);
            }
        }

        return $objects;
    }


    public function getById($id, $include = [])
    {
        $queryStr = "";
        if(!empty($include)) {
            $includeStr = implode(',', $include);
            $queryStr .= "?include=" . urlencode($includeStr);
        }

        $response = $this->apiClient->get("/operational-framework/structure/categories/{$id}{$queryStr}");

        if(!isset($response['data'])) {
            return null;
        }
        return new CategoryModel($response['data']);
    }
}