<?php
namespace App\User\Repositories\HR\Competency;

use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\Knowledge\CompetencyModel;

class CompetencyRepository {

    public function __construct(
        private ApiClient $apiClient) {
    }

    public function getAll($section_id = null) {
        $queryStr = $section_id ? "?section_id={$section_id}" : "";

        $response = $this->apiClient->get("/competencies$queryStr");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new CompetencyModel($object);
            }
        }

        return $objects;
    }

    public function getById($id, $include)
    {
        $includeStr = $include ? "?include=" . implode(',', $include) : "";

        $response = $this->apiClient->get("/competencies/{$id}{$includeStr}");

        return $response['data'] ? new CompetencyModel($response['data']) : null;
    }


}