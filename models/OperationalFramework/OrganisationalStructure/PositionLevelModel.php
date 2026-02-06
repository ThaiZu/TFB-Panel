<?php

namespace App\User\Models\OperationalFramework\OrganisationalStructure;


use App\User\Models\OperationalFramework\Knowledge\CompetencyModel;
use App\User\Models\OperationalFramework\OperationalActivities\TaskModel;

class PositionLevelModel implements \JsonSerializable
{

    private $id;
    private $id_path;
    private $stage_order;
    private $name;
    private $description;
    private $created_at;
    private $updated_at;
    private $competencies = [];
    private $requirements = [];
    private $tasks = [];


    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->id_path = $data['id_path'] ?? null;
        $this->stage_order = $data['stage_order'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;

        if(isset($data['competencies'])){
            foreach ($data['competencies'] as $competency){
                $this->competencies[] = new CompetencyModel($competency);
            }
        }

        if(isset($data['requirements'])){
            foreach ($data['requirements'] as $requirement){
                $this->requirements[] = new PositionLevelRequirementModel($requirement);
            }
        }

        if(isset($data['tasks'])){
            foreach ($data['tasks'] as $task){
                $this->tasks[] = new TaskModel($task);
            }
        }

    }

    public function jsonSerialize(): mixed
    {
        return [
            'id' => $this->id,
            'id_path' => $this->id_path,
            'stage_order' => $this->stage_order,
            'name' => $this->name,
            'description' => $this->description,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'competencies' => $this->competencies,
            'requirements' => $this->requirements,
            'tasks' => $this->tasks
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function GetIdPath()
    {
        return $this->id_path;
    }

    public function getStageOrder()
    {
        return $this->stage_order;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    public function getUpdatedAt()
    {
        return $this->updated_at;
    }

    public function getCompetencies()
    {
        return $this->competencies;
    }

    public function setCompetencies($competencies)
    {
        $this->competencies = $competencies;
    }
    public function getRequirements()
    {
        return $this->requirements;
    }

    public function getTasks()
    {
        return $this->tasks;
    }
}