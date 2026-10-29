<?php
declare(strict_types=1);
namespace App\User\Repositories\Employee;

use App\User\Core\ApiClient;
use RuntimeException;

class TeamManagementRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function employees(int $shop): array
    {
        return $this->read("/shops/{$shop}/employees?include=positions");
    }

    public function workstations(): array
    {
        $rows = $this->read('/operational-framework/workstations');
        foreach ($rows as $row) {
            if (!array_key_exists('sector_id', $row)) throw new RuntimeException('mapping_unavailable', 503);
        }
        return $rows;
    }

    public function products(int $shop): array
    {
        // All active, sale-enabled products in this shop's assortment, independent
        // of the selected calendar date. No global/admin product catalogue.
        return $this->read("/shops/{$shop}/products/available");
    }

    public function assign(int $employee, array $ids): array
    {
        $response = $this->apiClient->put("/employees/{$employee}/workstations", ['workstation_ids'=>$ids]);
        if (empty($response['success'])) {
            $status = (int)($response['code'] ?? 503);
            throw new RuntimeException('save_failed', in_array($status,[401,403,404,409,422],true) ? $status : 503);
        }
        return ['success'=>true];
    }

    public function schedulePdf(int $shop,array $query): array
    {
        return $this->apiClient->get('/shops/'.$shop.'/schedule/document?'.http_build_query($query),false);
    }
    private function read(string $endpoint): array
    {
        $response = $this->apiClient->get($endpoint);
        if (empty($response['success']) || !is_array($response['data'] ?? null) || !array_is_list($response['data'])) {
            $status = (int)($response['code'] ?? 503);
            throw new RuntimeException('unavailable', in_array($status,[401,403],true) ? $status : 503);
        }
        return $response['data'];
    }
}
