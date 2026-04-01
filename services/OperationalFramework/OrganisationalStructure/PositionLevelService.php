<?php
namespace App\User\Services\OperationalFramework\OrganisationalStructure;




use App\User\Models\OperationalFramework\OrganisationalStructure\PositionLevelModel;
use App\User\Models\OperationalFramework\OrganisationalStructure\PositionModel;
use App\User\Repositories\OperationalFramework\OrganisationalStructure\PositionLevelRepository;

class PositionLevelService
{
    public function __construct(
        private PositionLevelRepository $positionLevelRepository
    )
    {
    }

    public function getAll($include = [])
    {
        return $this->positionLevelRepository->getAll($include);
    }
    public function getByPositionId($id)
    {
        return $this->positionLevelRepository->getByPositionId($id);
    }

    public function getById($levelId, $include)
    {
        return $this->positionLevelRepository->getById($levelId, $include);
    }

    public function getCompetencies($id)
    {
        return $this->positionLevelRepository->getCompetencies($id);
    }


    public function getRequirements($id)
    {
        return $this->positionLevelRepository->getRequirements($id);
    }


    public function getPdf($id)
    {
        return $this->positionLevelRepository->getPdf($id);
    }


    public function getTasks($id)
    {
        return $this->positionLevelRepository->getTasks($id);
    }

    /**
     * Przypina kompetencje do levels wewnątrz positions, korzystając z listy $levels (z już załadowanymi competencies).
     *
     * @param PositionModel[]     $positions
     * @param PositionLevelModel[] $levelsWithCompetencies   // globalna lista poziomów, gdzie competencies są już wypełnione
     * @return PositionModel[] (te same obiekty, zmodyfikowane in-place)
     */
    public function assignCompetenciesToPositionLevels(array $positions, array $levelsWithCompetencies): array
    {
        // 1) Mapujemy level_id => competencies[]
        $competenciesByLevelId = [];
        foreach ($levelsWithCompetencies as $lvl) {
            $levelId = $lvl->getId();
            $competenciesByLevelId[$levelId] = $lvl->getCompetencies() ?? [];
        }

        // 2) Lecimy po positions->levels i wstrzykujemy competencies
        foreach ($positions as $pos) {
            $posLevels = $pos->getLevels() ?? [];

            foreach ($posLevels as $posLvl) {
                $levelId = $posLvl->getId();
                $posLvl->setCompetencies($competenciesByLevelId[$levelId] ?? []);
            }

            // jeśli PositionModel trzyma levels jako kopię i wymaga ponownego ustawienia
            // (zależy jak masz zrobione getLevels/setLevels)
            if (method_exists($pos, 'setLevels')) {
                $pos->setLevels($posLevels);
            }
        }

        return $positions;
    }
}