<?php
declare(strict_types=1);
namespace App\User\Services\Employee;

use App\User\Repositories\Employee\TeamManagementRepository;
use RuntimeException;

class TeamManagementService
{
    public function __construct(private TeamManagementRepository $repository, private TeamResponsibilityMap $map) {}

    public function schedulePdf(int $shop,array $query): array
    {
        if($shop<1)throw new RuntimeException('access',403);
        return $this->repository->schedulePdf($shop,$query);
    }
    public function snapshot(int $shop): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        return $this->map->build($shop,$this->repository->employees($shop),$this->repository->workstations(),$this->repository->products($shop));
    }

    public function assign(int $shop, int $employee, array $data): array
    {
        if ($shop < 1) throw new RuntimeException('access',403);
        $ids=$this->ids($data['workstation_ids'] ?? null);
        $expected=$this->ids($data['expected_workstation_ids'] ?? null);
        $person=null;
        foreach ($this->repository->employees($shop) as $row) {
            if ((int)($row['id'] ?? 0)===$employee && (int)($row['id_shop'] ?? 0)===$shop) { $person=$row; break; }
        }
        if ($person===null) throw new RuntimeException('employee_not_found',404);
        if ((bool)($person['soft_delete'] ?? false) || (isset($person['active']) && !(bool)$person['active'])) throw new RuntimeException('employee_inactive',422);
        $current=$this->ids(array_map(static fn(array $station): int=>(int)$station['id'],$person['workstations'] ?? []));
        if ($current!==$expected) throw new RuntimeException('assignment_conflict',409);
        $known=array_fill_keys(array_map(static fn(array $row): int=>(int)$row['id'],$this->repository->workstations()),true);
        foreach ($ids as $id) if (!isset($known[$id])) throw new RuntimeException('invalid_workstations',422);
        return $this->repository->assign($employee,$ids);
    }

    private function ids(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value) || count($value)>300) throw new RuntimeException('invalid_workstations',422);
        $ids=[];
        foreach ($value as $id) {
            if (!is_int($id) || $id<1) throw new RuntimeException('invalid_workstations',422);
            $ids[$id]=$id;
        }
        sort($ids,SORT_NUMERIC);
        return array_values($ids);
    }
}
