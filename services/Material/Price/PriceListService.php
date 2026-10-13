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
