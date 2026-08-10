<?php
namespace App\User\Services;

use App\User\Repositories\InvoicePeriodTransferReportRepository;
use GlobalRegistry;

class InvoicePeriodTransferReportService
{
    public function __construct(private InvoicePeriodTransferReportRepository $repository)
    {
    }

    public function getMonthlySummary(string $monthYear): array
    {
        return $this->repository->getMonthlySummary($monthYear, GlobalRegistry::get('user')->getIdShop());
    }

    public function getMonthlyDocument(string $monthYear, string $direction): array
    {
        return $this->repository->getMonthlyDocument($monthYear, $direction, GlobalRegistry::get('user')->getIdShop());
    }
}
