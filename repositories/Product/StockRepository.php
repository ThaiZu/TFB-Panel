<?php
namespace App\User\Repositories\Product;
use App\User\Core\ApiClient;
use RuntimeException;

class StockRepository
{
    public function __construct(private ApiClient $api) {}
    public function all(int $shop): array { return $this->unwrap($this->api->get('/panel/shops/'.$shop.'/inventory')); }
    public function movements(int $shop, array $filters): array
    {
        $query = http_build_query(array_filter($filters, static fn ($value): bool => $value !== '' && $value !== null));
        return $this->unwrap($this->api->get('/panel/shops/' . $shop . '/inventory/movements' . ($query === '' ? '' : '?' . $query)));
    }
    public function exportMovements(int $shop, array $filters): array
    {
        $query = http_build_query(array_filter($filters, static fn ($value): bool => $value !== '' && $value !== null));
        $response = $this->api->get('/panel/shops/' . $shop . '/inventory/movements/export' . ($query === '' ? '' : '?' . $query), false);
        if (!($response['success'] ?? false)) throw new RuntimeException('Movement export failed', (int) ($response['code'] ?? 502));
        return ['data' => (string) ($response['data'] ?? ''), 'filename' => (string) ($response['filename'] ?? 'product-movements.csv')];
    }

    public function save(int $shop,int $product,array $data): array
    {
        $response=$this->api->post('/panel/shops/'.$shop.'/inventory/'.$product,$data);
        if (!($response['success'] ?? false)) throw new RuntimeException('Inventory request failed',(int)($response['code'] ?? 502));
        return $response['data'] ?? [];
    }
    private function unwrap(array $response): array
    {
        if (!($response['success'] ?? false)) throw new RuntimeException('Inventory request failed',(int)($response['code'] ?? 502));
        if (!is_array($response['data'] ?? null)) throw new RuntimeException('Invalid inventory response',502);
        return $response['data'];
    }
}
