<?php
declare(strict_types=1);
namespace App\User\Services\Employee;

/** Pure projection. Only active employees cover products; all IDs are deduplicated.
 * This describes standing assignments, never time-dependent shift coverage.
 */
class TeamResponsibilityMap
{
    public function build(int $shop, array $employees, array $workstations, array $products): array
    {
        $stations = [];
        foreach ($workstations as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id < 1) continue;
            $stations[$id] = ['id'=>$id,'name'=>(string)($row['name'] ?? ''),
                'sector_id'=>isset($row['sector_id']) ? (int)$row['sector_id'] : null];
        }
        $sectors = $productIndex = $unclassified = [];
        foreach ($products as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id < 1 || isset($productIndex[$id]) || (isset($row['is_active']) && !(bool)$row['is_active'])
                || (isset($row['sale_enabled']) && !(bool)$row['sale_enabled'])) continue;
            $product = ['id'=>$id,'name'=>(string)($row['name'] ?? ''),'sector_id'=>isset($row['sector_id']) ? (int)$row['sector_id'] : null];
            $productIndex[$id] = $product;
            $sector = $product['sector_id'];
            if (!$sector) { $unclassified[]=$product; continue; }
            if (!isset($sectors[$sector])) $sectors[$sector] = ['id'=>$sector,'name'=>(string)($row['sector_name'] ?? ''),'products'=>[], 'employee_ids'=>[]];
            $sectors[$sector]['products'][]=$product;
        }
        $people = $usedStations = $unlinkedStations = [];
        foreach ($employees as $row) {
            // Never project data from another shop, even if a source responds incorrectly.
            if ((int)($row['id_shop'] ?? 0) !== $shop || (bool)($row['soft_delete'] ?? false)
                || (array_key_exists('active',$row) && !(bool)$row['active'])) continue;
            $id = (int)($row['id'] ?? 0);
            if ($id < 1) continue;
            $name = trim((string)($row['name'] ?? '').' '.(string)($row['surname'] ?? ''));
            $person = ['id'=>$id,'name'=>$name !== '' ? $name : (string)($row['display_name'] ?? '#'.$id),
                'positions'=>array_values(array_filter(array_map(static fn(array $p): string=>(string)($p['name'] ?? ''),$row['positions'] ?? []))),
                'workstations'=>[], 'sector_ids'=>[], 'product_ids'=>[]];
            $assigned = [];
            foreach ($row['workstations'] ?? [] as $connection) {
                $stationId = (int)($connection['id'] ?? 0);
                if (isset($assigned[$stationId])) continue;
                $assigned[$stationId]=true;
                $station=$stations[$stationId] ?? ['id'=>$stationId,'name'=>(string)($connection['name'] ?? ''),'sector_id'=>null];
                if (!empty($connection['name'])) $station['name']=(string)$connection['name'];
                $person['workstations'][]=$station;
                $usedStations[$stationId]=true;
                $sector=$station['sector_id'];
                if (!$sector) { $unlinkedStations[$stationId]=$station; continue; }
                if (!isset($sectors[$sector])) continue; // No products in this shop's assortment.
                $person['sector_ids'][$sector]=$sector;
                $sectors[$sector]['employee_ids'][$id]=$id;
                foreach ($sectors[$sector]['products'] as $product) $person['product_ids'][$product['id']]=$product['id'];
            }
            $person['sector_ids']=array_values($person['sector_ids']);
            $person['product_ids']=array_values($person['product_ids']);
            $people[$id]=$person;
        }
        $covered = 0;
        $gaps=[];
        foreach ($sectors as &$sector) {
            $sector['employee_ids']=array_values($sector['employee_ids']);
            usort($sector['products'],static fn(array $a,array $b): int=>strnatcasecmp($a['name'],$b['name']));
            if ($sector['employee_ids']) $covered+=count($sector['products']);
            else $gaps[]=$sector;
        }
        unset($sector);
        uasort($sectors,static fn(array $a,array $b): int=>strnatcasecmp($a['name'],$b['name']));
        uasort($people,static fn(array $a,array $b): int=>strnatcasecmp($a['name'],$b['name']));
        return ['employees'=>array_values($people),'workstations'=>array_values($stations),'sectors'=>array_values($sectors),
            'unclassified_products'=>$unclassified,'unlinked_workstations'=>array_values($unlinkedStations),'gaps'=>$gaps,
            'summary'=>['employees'=>count($people),'workstations'=>count($usedStations),'products'=>count($productIndex),
                'covered_products'=>$covered,'uncovered_products'=>count($productIndex)-$covered,'uncovered_sectors'=>count($gaps)]];
    }
}
