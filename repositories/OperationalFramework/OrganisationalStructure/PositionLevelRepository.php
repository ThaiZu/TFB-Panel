<?php
namespace App\User\Repositories\OperationalFramework\OrganisationalStructure;


use App\User\Core\ApiClient;
use App\User\Models\OperationalFramework\Knowledge\CompetencyModel;
use App\User\Models\OperationalFramework\OrganisationalStructure\PositionLevelModel;
use App\User\Models\OperationalFramework\OrganisationalStructure\PositionLevelRequirementModel;

class PositionLevelRepository {

    public function __construct(
        private ApiClient $apiClient) {
    }

    public function getAll($include = []) {

        $queryStr = "";
        if(!empty($include)) {
            $includeStr = implode(',', $include);
            $queryStr .= ($queryStr === "" ? "?" : "&") . "include=" . urlencode($includeStr);
        }

        $response = $this->apiClient->get("/position-levels$queryStr");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new PositionLevelModel($object);
            }
        }

        return $objects;
    }

    public function getByPositionId($id)
    {
        $response = $this->apiClient->get("/positions/$id/levels");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new PositionLevelModel($object);
            }
        }

        return $objects;
    }

    public function getById($levelId, $include = [])
    {
        $queryStr = "";
        if(!empty($include)) {
            $includeStr = implode(',', $include);
            $queryStr .= ($queryStr === "" ? "?" : "&") . "include=" . urlencode($includeStr);
        }

        $response = $this->apiClient->get("/position-levels/{$levelId}{$queryStr}");

        return $response['data'] ? new PositionLevelModel($response['data']) : null;
    }

    public function getCompetencies($id)
    {
        $response = $this->apiClient->get("/position-levels/{$id}/competencies");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new CompetencyModel($object);
            }
        }

        return $objects;
    }


    public function getRequirements($id)
    {
        $response = $this->apiClient->get("/position-levels/{$id}/requirements");
        $objects = [];

        if(isset($response['data'])){
            foreach ($response['data'] as $object){
                $objects[] = new PositionLevelRequirementModel($object);
            }
        }

        return $objects;
    }

    public function getPdf($levelId)
    {
        return $this->apiClient->get("/position-levels/{$levelId}/pdf", false);
    }

    public function getTasks($id)
    {
        return $this->apiClient->get("/position-levels/{$id}/tasks");
    }
}