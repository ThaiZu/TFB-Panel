<?php
namespace App\User\Services\Product;
use App\User\Repositories\Product\StockRepository;
use RuntimeException;

class StockService
{
    public function __construct(private StockRepository $repository) {}
    public function all(int $shop): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required',403);
        return $this->repository->all($shop);
    }
    public function movements(int $shop, array $filters): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required',403);
        return $this->repository->movements($shop, $filters);
    }
    public function exportMovements(int $shop, array $filters): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required',403);
        return $this->repository->exportMovements($shop, $filters);
    }

    public function save(int $shop,int $product,array $data): array
    {
        if ($shop <= 0) throw new RuntimeException('Shop required',403);
        if ($product <= 0) throw new RuntimeException('Invalid product',422);
        foreach (['in_stock','expected_in_stock'] as $field) {
            if (!is_scalar($data[$field] ?? null) || !preg_match('/^\d{1,8}(?:\.\d{1,4})?$/D',(string)$data[$field])) throw new RuntimeException('Invalid quantity',422);
        }
        if (!array_key_exists('expected_initialized_at',$data) || ($data['expected_initialized_at'] !== null && !is_string($data['expected_initialized_at']))) throw new RuntimeException('Invalid inventory state',422);
        if (!is_string($data['idempotency_key'] ?? null) || !preg_match('/^[a-zA-Z0-9_-]{16,100}$/D',$data['idempotency_key'])) throw new RuntimeException('Invalid request key',422);
        if (array_key_exists('expected_movement_id',$data) && (!is_string($data['expected_movement_id']) || !preg_match('/^(0|[1-9][0-9]{0,18})$/D',$data['expected_movement_id']))) throw new RuntimeException('Invalid movement identifier',422);
        return $this->repository->save($shop,$product,array_intersect_key($data,array_flip(['in_stock','expected_in_stock','expected_initialized_at','expected_movement_id','idempotency_key'])));
    }
}
