<?php
declare(strict_types=1);
namespace App\User\Services\Employee;

use App\User\Repositories\Employee\TeamManagementRepository;

/** The section of each workstation, by the rule of the planning (eqpPlanningPdfHtml): its sector, otherwise the counter for sales. */
class EmployeeSections
{
    private const SALES = '/vente|vendeu|comptoir|caisse|verkoop|kassa|sprzeda|sales|counter/i';

    public function __construct(private TeamManagementRepository $repository) {}

    /** @return array<int, array{name: ?string, counter: bool}> */
    public function forShop(int $shop): array
    {
        return self::map($this->repository->workstations(), $this->repository->products($shop));
    }

    /**
     * Sector names only exist on the products. A workstation with neither a sector nor sales keeps its own name on the page.
     * @return array<int, array{name: ?string, counter: bool}>
     */
    public static function map(array $workstations, array $products): array
    {
        $names = [];
        foreach ($products as $product) {
            $sector = (int)($product['sector_id'] ?? 0);
            if ($sector > 0 && ($names[$sector] ?? '') === '') $names[$sector] = trim((string)($product['sector_name'] ?? ''));
        }
        $sections = [];
        foreach ($workstations as $workstation) {
            $id = (int)($workstation['id'] ?? 0);
            if ($id < 1) continue;
            $sector = (int)($workstation['sector_id'] ?? 0);
            $sections[$id] = $sector > 0
                ? ['name' => ($names[$sector] ?? '') ?: 'Secteur '.$sector, 'counter' => false]
                : ['name' => null, 'counter' => preg_match(self::SALES, (string)($workstation['name'] ?? '')) === 1];
        }
        return $sections;
    }
}
