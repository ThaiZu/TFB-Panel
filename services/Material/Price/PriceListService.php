<?php
namespace App\User\Services\Material\Price;

use App\User\Repositories\Material\Price\PriceListRepository;

class PriceListService
{
    public function __construct(
        private PriceListRepository $priceListRepository
    )
    {}

    public function getPriceListPDF($idSupplier)
    {
        return $this->priceListRepository->getPriceListPDF(\GlobalRegistry::get('user')->getIdShop(), $idSupplier);
    }

    public function getPriceListSchedule($idSupplier): array
    {
        $idShop = \GlobalRegistry::get('user')->getIdShop();
        return $this->priceListRepository->getPriceListSchedule($idShop, $idSupplier);
    }

    public function getGlobalPriceListSchedule($idSupplier): array
    {
        return $this->priceListRepository->getGlobalPriceListSchedule($idSupplier);
    }

    public function getAggregatedGlobalPriceSchedule(array $suppliers): array
    {
        $rows = [];
        foreach ($suppliers as $supplier) {
            if (!is_object($supplier) || !method_exists($supplier, 'getId')) {
                continue;
            }
            $supplierId = (int) $supplier->getId();
            if ($supplierId <= 0) {
                continue;
            }
            $schedule = $this->getGlobalPriceListSchedule($supplierId);
            foreach ($schedule as $item) {
                $row = is_object($item) && method_exists($item, 'jsonSerialize') ? $item->jsonSerialize() : (array) $item;
                $row['supplier_id'] = $supplierId;
                $row['supplier_name'] = method_exists($supplier, 'getName') ? $supplier->getName() : '';
                $rows[] = $row;
            }
        }

        $today = date('Y-m-d');
        $currentDates = [];
        foreach ($rows as $row) {
            $key = $row['supplier_id'] . ':' . ($row['product_id'] ?? '');
            $date = (string) ($row['valid_from'] ?? '');
            if ($date <= $today && $date > ($currentDates[$key] ?? '')) {
                $currentDates[$key] = $date;
            }
        }
        foreach ($rows as &$row) {
            $key = $row['supplier_id'] . ':' . ($row['product_id'] ?? '');
            $row['is_history'] = (string) ($row['valid_from'] ?? '') < ($currentDates[$key] ?? '');
        }
        unset($row);

        usort($rows, static function (array $a, array $b): int {
            return [strtolower((string)($a['name'] ?? '')), strtolower((string)($a['supplier_name'] ?? '')), (string)($a['valid_from'] ?? '')]
                <=> [strtolower((string)($b['name'] ?? '')), strtolower((string)($b['supplier_name'] ?? '')), (string)($b['valid_from'] ?? '')];
        });

        return $rows;
    }

    /** One product per supplier, with current price separate from future changes and history. */
    public function getGroupedGlobalPriceSchedule(array $suppliers): array
    {
        $groups=[];
        $today=date('Y-m-d');
        foreach ($this->getAggregatedGlobalPriceSchedule($suppliers) as $row) {
            $key=$row['supplier_id'].':'.$row['product_id'];
            $groups[$key] ??= ['current'=>null,'scheduled'=>[],'history'=>[]];
            $groups[$key]['history'][]=$row;
            if ((string)$row['valid_from']>$today) {
                $groups[$key]['scheduled'][]=$row;
            } elseif ($groups[$key]['current']===null || $row['valid_from']>$groups[$key]['current']['valid_from']) {
                $groups[$key]['current']=$row;
            }
        }
        $products=[];
        foreach ($groups as $group) {
            foreach (['scheduled','history'] as $key) {
                usort($group[$key],static fn(array $a,array $b): int=>strcmp($a['valid_from'],$b['valid_from']));
            }
            $representative=$group['current'] ?? $group['scheduled'][0] ?? end($group['history']);
            $products[]=array_merge($representative,$group);
        }
        usort($products,static fn(array $a,array $b): int=>
            [strtolower($a['name'] ?? ''),strtolower($a['supplier_name'] ?? '')]
            <=> [strtolower($b['name'] ?? ''),strtolower($b['supplier_name'] ?? '')]);
        return $products;
    }

    public function getBatchDetails($batchId): array
    {
        return $this->priceListRepository->getBatchDetails($batchId);
    }

    public function confirmBatchRead($idNotification): bool
    {
        $user   = \GlobalRegistry::get('user');
        return $this->priceListRepository->confirmBatchRead(
            $idNotification,
            $user->getIdShop(),
            $user->getId()
        );
    }
}
