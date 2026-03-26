<?php
namespace App\User\Services\OperationalFramework\Structure;


use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\Structure\SectionModel;

class SectionRepository
{
    public function __construct(
        private ApiClient $apiClient
    )
    {
    }

    public function getAll()
    {
        $response = $this->apiClient->get("/operational-framework/structure/sections");

        $objects = [];
        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new SectionModel($object);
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

        $response = $this->apiClient->get("/operational-framework/structure/sections/{$id}{$queryStr}");

        if(!isset($response['data'])) {
            return null;
        }
        return new SectionModel($response['data']);
    }
}