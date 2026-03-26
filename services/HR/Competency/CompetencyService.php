<?php
namespace App\User\Services\HR\Competency;


use App\User\Repositories\HR\Competency\CompetencyRepository;

class CompetencyService
{
    public function __construct(
        private CompetencyRepository $competencyRepository
    )
    {
    }

    public function getAll($section_id = null)
    {
        return $this->competencyRepository->getAll($section_id);
    }


    public function getById(int $id, array $include = [])
    {
        return $this->competencyRepository->getById($id, $include);
    }


    public function getGroupedBySection($sections, $competencies)
    {
        $response = [];

        /* @var $section \App\Admin\Models\OperationalFramework\Structure\SectionModel; */
        foreach ($sections as $section)
        {
            $response[$section->getId()] = [
                'id' => $section->getId(),
                'name' => $section->getName(),
                'description' => $section->getDescription(),
                'competencies' => []
            ];
        }

        foreach ($competencies as $competency)
        {
            $sectionId = $competency->getSectionId();
            if(isset($response[$sectionId]))
            {
                $response[$sectionId]['competencies'][] = $competency;
            }
        }
        return $response;
    }

    public function filterAvailable($allCompetencies, $usedCompetencies)
    {
        $usedIds = array_map(function($competency){
            return $competency->getId();
        }, $usedCompetencies);

        return array_filter($allCompetencies, function($competency) use ($usedIds){
            return !in_array($competency->getId(), $usedIds);
        });
    }
}