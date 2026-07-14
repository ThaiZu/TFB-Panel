<?php

namespace App\User\Repositories\Sale;

use App\User\Core\ApiClient;

class SalesCorrectionRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function getTransactionState(int $transactionId): array
    {
        return $this->mapGetResponse($this->apiClient->get("/transactions/{$transactionId}/correction-state"));
    }

    public function create(int $transactionId, array $payload): array
    {
        return $this->apiClient->post("/transactions/{$transactionId}/corrections", $payload);
    }

    public function getByTransaction(int $transactionId): array
    {
        return $this->mapGetResponse($this->apiClient->get("/transactions/{$transactionId}/corrections"));
    }

    public function getByShop(int $shopId, array $filters): array
    {
        $response = empty($filters)
            ? $this->apiClient->get("/shops/{$shopId}/sales-corrections")
            : $this->apiClient->where("/shops/{$shopId}/sales-corrections", $filters);

        return $this->mapGetResponse($response);
    }

    public function getDetails(int $id): array
    {
        return $this->mapGetResponse($this->apiClient->get("/sales-corrections/{$id}"));
    }

    public function cancel(int $id, string $reason): array
    {
        return $this->apiClient->post("/sales-corrections/{$id}/cancel", ['reason' => $reason]);
    }

    public function getDocument(int $id): array
    {
        return $this->apiClient->get("/sales-corrections/{$id}/document", false);
    }

    private function mapGetResponse(array $response): array
    {
        return [
            'success' => $response['success'] ?? false,
            'data' => is_array($response['data'] ?? null) ? $response['data'] : [],
            'description' => $response['description'] ?? null,
            'code' => $response['code'] ?? 500,
        ];
    }
}
