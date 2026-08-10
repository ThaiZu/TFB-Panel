<?php

namespace App\User\Repositories\Sale;

use App\User\Core\ApiClient;

class SalesAnomalyRepository
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    public function getAlerts(array $filters): array
    {
        $response = empty($filters)
            ? $this->apiClient->get('/panel/sales-anomalies')
            : $this->apiClient->where('/panel/sales-anomalies', $filters);

        return $this->mapGetResponse($response);
    }

    public function getAlert(int $id): array
    {
        return $this->mapGetResponse($this->apiClient->get("/panel/sales-anomalies/{$id}"));
    }

    public function downloadReportPdf(array $filters): array
    {
        return empty($filters)
            ? $this->apiClient->get('/panel/sales-anomalies/report.pdf', false)
            : $this->apiClient->where('/panel/sales-anomalies/report.pdf', $filters, false);
    }

    public function detect(array $payload): array
    {
        return $this->apiClient->post('/panel/sales-anomalies/detect', $payload);
    }

    public function updateStatus(int $id, string $status): array
    {
        return $this->apiClient->patch("/panel/sales-anomalies/{$id}/status", ['status' => $status]);
    }

    private function mapGetResponse(array $response): array
    {
        $body = $response['data'] ?? [];
        $payload = isset($body['data']) && is_array($body['data']) ? $body['data'] : $body;

        return [
            'success' => ($response['success'] ?? false) && (($body['success'] ?? true) !== false),
            'data' => is_array($payload) ? $payload : [],
            'description' => $response['description'] ?? ($body['description'] ?? null),
            'code' => $response['code'] ?? 500,
        ];
    }
}
