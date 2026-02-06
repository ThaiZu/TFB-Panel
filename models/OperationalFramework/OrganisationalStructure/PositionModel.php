<?php
namespace App\User\Models\OperationalFramework\OrganisationalStructure;

class PositionModel implements \JsonSerializable
{

    private $id;
    private $name;
    private $description;
    private $levels = [];

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->description = $data['description'] ?? null;

        if(isset($data['levels'])){
            foreach ($data['levels'] as $level){
                $this->levels[] = new PositionLevelModel($level);
            }
        }
    }

    public function jsonSerialize() : mixed
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'levels' => $this->levels,
        ];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function getLevels()
    {
        return $this->levels;
    }

    public function getUsedCompetencies()
    {
        foreach($this->levels as $level){
            foreach($level->getCompetencies() as $competency){
                $usedCompetencies[$competency->getId()] = $competency;
            }
        }
        return $usedCompetencies ?? [];
    }

    public function getUsedTasks()
    {
        foreach($this->levels as $level){
            foreach($level->getTasks() as $task){
                $usedTasks[$task->getId()] = $task;
            }
        }
        return $usedTasks ?? [];
    }
}